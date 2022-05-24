<?php

namespace Modules\StudentAssignment\Http\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Result\Entities\Result;
use Modules\Result\Http\Controllers\ResultController;
use Modules\StudentAssignment\Emails\StudentAssignmentCreated;
use Modules\StudentAssignment\Emails\StudentAssignmentUpdated;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Exports\AssignmentExport;
use Modules\StudentAssignment\Http\Requests\DestroyMultipleRequest;
use Modules\StudentAssignment\Http\Requests\SubmitStudentAssignmentRequest;
use Modules\StudentAssignment\Http\Requests\UpdateMultipleRequest;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResubmissionResource;
use Modules\StudentAssignment\Imports\StudentAssignmentImport;
use Throwable;

trait StudentAssignmentTrait
{
    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function import(Request $request): JsonResponse
    {
        if (!$request->has('file')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'file' => 'File is required'
            ]);
        }
        Validator::make(
            [
                'file' => $request->file('file'),
                'extension' => strtolower(
                    $request->file('file')?->getClientOriginalExtension()
                )
            ],
            [
                'file' => 'required',
                'extension' => 'required|in:csv,xlsx'
            ]
        );
        $import = new StudentAssignmentImport(
            auth()->user()->id,
            $request->file->getClientOriginalExtension(),
            $this->topicRepo,
            $this->enrollmentRepo,
            $this->assignmentRepo,
            $this->studentAssignmentRepo,
            $this->tagRepo
        );
        try {
            $import->import($request->file('file'));
        } catch (ValidationException $e) {
            return $e->failures();
        }

        return apiResponse('', 'Assignments created by import file');
    }

    public function export()
    {
        return $this->excel->download(
            new AssignmentExport($this->studentAssignmentRepo),
            'assignments.csv',
            Excel::CSV
        );
    }

    /**
     * @param DestroyMultipleRequest $request
     * @return JsonResponse
     */
    public function destroyMultiple(
        DestroyMultipleRequest $request
    ): JsonResponse {
        $this->studentAssignmentRepo->deleteMultipleWhereStatusIsNotSubmitted(
            $request->ids
        );
        return apiResponse([], 'Student Assignments deleted successfully');
    }

    /**
     * @param UpdateMultipleRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function updateMultiple(UpdateMultipleRequest $request): JsonResponse
    {
        $request->request->add(['updated_by' => auth()->user()->id]);

        // If we found a topic then
        if (
            $topic = $this->topicRepo->find(
                'title',
                $request['assignment_topic']
            )
        ) {
            DB::transaction(function () use ($topic, $request) {
                $this->workingForUpdatingMultiple($request, $topic);
            });
            return apiResponse(
                [],
                'Student Assignments updated successfully',
                statusCode: 200
            );
        }

        // If we didn't find a topic then
        DB::transaction(function () use ($request) {
            $topic = $this->topicRepo->create([
                'title' => $request['assignment_topic'],
                'created_by' => $request['updated_by']
            ]);
            $this->workingForUpdatingMultiple($request, $topic);
        });
        return apiResponse(
            [],
            'Student Assignments updated successfully',
            statusCode: 200
        );
    }

    private function workingForUpdatingMultiple($request, $topic): void
    {
        $request->request->add(['topic_id' => $topic->id]);
        foreach ($request['ids'] as $id) {
            $studentAssignment = $this->studentAssignmentRepo->find('id', $id);
            if ($studentAssignment !== null) {
                $this->studentAssignmentRepo->update(
                    $studentAssignment->id,
                    $request->only([
                        'submission_last_date',
                        'number_of_exercises',
                        'updated_by'
                    ])
                );
                $this->assignmentRepo->update(
                    $studentAssignment?->assignment_id,
                    $request->only([
                        'assignment_download_file',
                        'assignment_type',
                        'topic_id',
                        'plagiarism',
                        'word_count',
                        'updated_by'
                    ])
                );

                // Sync Tags
                $this->syncTags($request, $studentAssignment?->assignment);

                // Send the Mail to Student
                Mail::to($studentAssignment->enrollment->student->email)->queue(
                    new StudentAssignmentUpdated($studentAssignment)
                );

                // Send the Mail to Admin
                Mail::to(env('ADMIN_EMAIL'))->queue(
                    new StudentAssignmentUpdated($studentAssignment)
                );
            }
        }
    }

    /**
     * @param $request
     * @param $assignment
     * @return void
     */
    private function syncTags($request, $assignment): void
    {
        if ($request->has('tags')) {
            $tagIds = collect([]);
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::ASSIGNMENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $tagIds->push($newTag->id);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $tagIds->push($tag->id);
                }
            }
            $assignment->tags()->sync($tagIds->all());
        }
    }

    /**
     * @param $request
     * @param $topicId
     * @param $enrollment
     * @return Model
     */
    public function createAssignment($request, $topicId, $enrollment): Model
    {
        return $this->assignmentRepo->create([
            'course_id' => $enrollment['course_id'],
            'assignment_code' => 'AL-' . $enrollment['course_id'],
            'assignment_type' => $request['assignment_type'],
            'number_of_exercises' => $request['number_of_exercises'],
            'topic_id' => $topicId,
            'assignment_download_file' => $request['assignment_download_file'],
            'plagiarism' => $request['plagiarism'],
            'word_count' => $request['word_count'],
            'package_id' => $enrollment['package_id'],
            'created_by' => $request['created_by']
        ]);
    }

    /**
     * @param $request
     * @param $enrollmentId
     * @param $assignmentId
     * @return Model
     */
    public function createStudentAssignment(
        $request,
        $enrollmentId,
        $assignmentId
    ): Model {
        $studentAssignment = $this->studentAssignmentRepo->create([
            'enrollment_id' => $enrollmentId,
            'assignment_id' => $assignmentId,
            'submit_counter' => 4,
            'submission_last_date' => $request['submission_last_date'],
            'number_of_exercises' => $request['number_of_exercises'],
            'created_by' => $request['created_by']
        ]);
        Mail::to($studentAssignment->enrollment->student->email)->queue(
            new StudentAssignmentCreated($studentAssignment)
        );
        return $studentAssignment;
    }

    /**
     * @param SubmitStudentAssignmentRequest $request
     * @param StudentAssignment $studentAssignment
     * @return JsonResponse
     * @throws Throwable
     */
    public function submit(
        SubmitStudentAssignmentRequest $request,
        StudentAssignment $studentAssignment
    ): JsonResponse {
        if (
            $studentAssignment->status === StudentAssignment::STATUS_SUBMITTED
        ) {
            return apiResponse(
                [],
                'Can not submit an already submitted assignment',
                'error',
                403
            );
        }
        $request->request->add([
            'student_id' => $studentAssignment->enrollment->student_id,
            'assignment_id' => $studentAssignment->id
        ]);

        DB::transaction(static function () use ($request, $studentAssignment) {
            $studentAssignment->update([
                'submit_counter' => $studentAssignment->submit_counter + 1,
                'status' => StudentAssignment::STATUS_SUBMITTED
            ]);
            $studentAssignment
                ->addMediaFromRequest('file')
                ->toMediaCollection('student_assignments', 's3');
            $newMedia =
                count(
                    $studentAssignment->fresh()?->getMedia(
                        'student_assignments'
                    )
                ) - 1;

            if (
                $studentAssignment->assignment->assignment_type ==
                Assignment::TYPE_WRITTEN
            ) {
                $total_marks =
                    json_decode(
                        $studentAssignment->enrollment->passing_criteria
                    )[0]->perWriMarkrs ?? 10;
            }

            if (
                $studentAssignment->assignment->assignment_type ==
                Assignment::TYPE_SUBJECTIVE
            ) {
                $total_marks =
                    json_decode(
                        $studentAssignment->enrollment->passing_criteria
                    )[0]->perSubMarks ?? 10;
            }

            $request->request->add([
                'submitted_file' => $studentAssignment->fresh()?->getMedia(
                    'student_assignments'
                )[$newMedia]?->getUrl(),
                'total_marks' => $total_marks
            ]);
            app(ResultController::class)->createResult($request);
        });

        return apiResponse(
            [],
            'Assignment submitted successfully',
            statusCode: 201
        );
    }

    /**
     * @param Request $request
     * @param StudentAssignment $studentAssignment
     * @return JsonResponse
     * @throws Throwable
     */
    public function re_submit(
        Request $request,
        StudentAssignment $studentAssignment
    ): JsonResponse {
        Validator::make($request->all(), [
            'result_id' => ['required', 'exists:results,id'],
            'reason' => ['required']
        ])->validate();

        if (
            !auth()->user()?->hasRole('super-admin') &&
            !auth()->user()?->hasRole('admin')
        ) {
            return apiResponse(
                [],
                'Only Admin / Super Admin can mark For resubmission',
                403
            );
        }

        if (
            $studentAssignment->status !== StudentAssignment::STATUS_SUBMITTED
        ) {
            return apiResponse(
                [],
                'Can not re-submit a non submitted assignment',
                403
            );
        }
        $resubmitData = DB::transaction(function () use (
            $request,
            $studentAssignment
        ) {
            if ($request['reason'] == 1) {
                $reason = Result::REASON_ONE;
            }
            if ($request['reason'] == 2) {
                $reason = Result::REASON_TWO;
            }
            if ($request['reason'] == 3) {
                $reason = Result::REASON_THREE;
            }
            if ($request['reason'] == 4) {
                $reason = Result::REASON_FOUR;
            }

            $this->resultRepo->update($request['result_id'], [
                'status' => Result::RESUBMIT,
                'reason' => $reason,
                'resubmission_feedback' => $request['feedback']
            ]);

            return $studentAssignment->update([
                'status' => StudentAssignment::STATUS_ACTIVE,
                'submit_counter' => $studentAssignment->submit_counter + 1
            ]);
        });

        return $resubmitData
            ? apiResponse(
                $resubmitData,
                'Assignment status changed to re-submit successfully',
                200
            )
            : apiResponse([], 'Some Error Occurred', 500);
    }

    /**
     * @param $assignment_id
     * @param $student_id
     * @return JsonResponse
     */
    public function getStudentAssignmentResubmissionList(
        $assignment_id,
        $student_id
    ): JsonResponse {
        $resubmitData = StudentAssignmentResubmissionResource::collection(
            $this->resultRepo->getStudentAssignmentResubmissionList(
                $assignment_id,
                $student_id
            )
        );

        return $resubmitData
            ? apiResponse($resubmitData, 'Successful', 200)
            : apiResponse([], 'Some Error Occurred', 500);
    }

    /**
     * @return JsonResponse
     */
    public function studentAssignmentsDashboardData(): JsonResponse
    {
        return apiResponse([
            'total' => $this->studentAssignmentRepo
                ->allWithSearchWithOutPagination()
                ->count(),
            'pending' => $this->studentAssignmentRepo->totalStudentAssignmentsWhereStatusIsPending(),
            'submitted' => $this->studentAssignmentRepo->totalStudentAssignmentsWhereStatusIsSubmitted(),
            'reviewed' => $this->studentAssignmentRepo->totalStudentAssignmentsWhereStatusIsEvaluated(),
            'bar' => [
                ['Days', 'Total', 'Pending', 'Submitted', 'Reviewed'],
                [
                    '7 days',
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDays(
                        7
                    ),
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDaysWhereStatusIsPending(
                        7
                    ),
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDaysWhereStatusIsSubmitted(
                        7
                    ),
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDaysWhereStatusIsEvaluated(
                        7
                    )
                ],
                [
                    '30 days',
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDays(
                        30
                    ),
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDaysWhereStatusIsPending(
                        30
                    ),
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDaysWhereStatusIsSubmitted(
                        30
                    ),
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDaysWhereStatusIsEvaluated(
                        30
                    )
                ],
                [
                    '90 days',
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDays(
                        90
                    ),
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDaysWhereStatusIsPending(
                        90
                    ),
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDaysWhereStatusIsSubmitted(
                        90
                    ),
                    $this->studentAssignmentRepo->totalStudentAssignmentsForLastSpecificDaysWhereStatusIsEvaluated(
                        90
                    )
                ]
            ]
        ]);
    }

    /**
     * @param $request
     * @param $assignment
     * @return void
     */
    private function attachTags($request, $assignment): void
    {
        if ($request->has('tags')) {
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::ASSIGNMENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $assignment->tags()->attach($newTag->id, []);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $assignment->tags()->attach($tag->id, []);
                }
            }
        }
    }
}

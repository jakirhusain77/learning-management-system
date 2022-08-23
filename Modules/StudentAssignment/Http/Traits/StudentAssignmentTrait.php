<?php

namespace Modules\StudentAssignment\Http\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\StudentAssignment\Emails\StudentAssignmentCreated;
use Modules\StudentAssignment\Emails\StudentAssignmentUpdated;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Exports\AssignmentExport;
use Modules\StudentAssignment\Http\Requests\DestroyMultipleRequest;
use Modules\StudentAssignment\Http\Requests\SubmitStudentAssignmentRequest;
use Modules\StudentAssignment\Http\Requests\UpdateMultipleRequest;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResubmissionResource;
use Modules\StudentAssignment\Imports\StudentAssignmentImport;
use Modules\StudentAssignment\Jobs\AssignmentCSVDownload;
use Modules\StudentAssignment\Jobs\StudentAssignmentCSVExportStartedJob;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;
use Throwable;

trait StudentAssignmentTrait
{
    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->studentAssignmentRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->studentAssignmentRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->studentAssignmentRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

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
        try {
            $user = auth()->user();
            $file = $request->file('file');
            $fileName =
                $user->first_name .
                '_' .
                rand(10000, 50000) .
                '_' .
                time() .
                '.' .
                $file->extension();
            $type = $file->getClientMimeType();
            $size = $file->getSize();

            $file->storeAs('imports/assignments', $fileName, 's3');

            $full_path = Storage::disk('s3')->url(
                "imports/assignments/{$fileName}"
            );
        } catch (ValidationException $e) {
            return $e->failures();
        }
        $import = new StudentAssignmentImport(
            auth()->user()->id,
            $request->file->getClientOriginalExtension(),
            $this->topicRepo,
            $this->enrollmentRepo,
            $this->assignmentRepo,
            $this->studentAssignmentRepo,
            $this->tagRepo,
            $full_path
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
        $filename = 'assignments-' . time() . request()?->user()->id . '.csv';

        $data['user_name'] = auth()->user()->full_name;
        $data['csv_from_listing'] = 'Student Assignment';
        $data['subject1'] = 'Student Assignment CSV Export Started';
        $data['subject2'] = 'Student Assignment CSV Export file Download';
        $data['file_name'] = $filename;
        $data['path'] = Storage::disk('s3')->url(
            "exports/tmp/assignments/{$filename}"
        );

        StudentAssignmentCSVExportStartedJob::dispatch($data, auth()->user());

        $this->excel
            ->queue(
                new AssignmentExport(),
                "exports/tmp/assignments/{$filename}",
                's3'
            )
            ->chain([new AssignmentCSVDownload(request()?->user(), $data)]);
        return apiResponse(
            '',
            'Assignment Csv file exporting started',
            'success'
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
                $enrollment = Enrollment::where(
                    'id',
                    $studentAssignment->enrollment_id
                )->first();
                if ($enrollment->package_id == null) {
                    $this->studentAssignmentRepo->update(
                        $studentAssignment->id,
                        $request->only([
                            'submission_last_date',
                            'number_of_exercises',
                            'updated_by'
                        ])
                    );
                } else {
                    // if package id exist, then we can neglect submission_last_date
                    $this->studentAssignmentRepo->update(
                        $studentAssignment->id,
                        $request->only(['number_of_exercises', 'updated_by'])
                    );
                }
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
        $pragData = $studentAssignment
            ->results()
            ->latest()
            ->first('plagiarism_result');
        if (!$pragData) {
            $pragData['plagiarism_result'] = null;
        }

        if (
            $studentAssignment->status ===
                StudentAssignment::STATUS_SUBMITTED &&
            $pragData['plagiarism_result'] < 40
        ) {
            return apiResponse(
                [],
                'Can not submit an already submitted assignment',
                'error',
                403
            );
        }

        if ($studentAssignment->submit_counter <= 0) {
            return apiResponse(
                [],
                'Submission counter full. Assignment expired',
                'error',
                403
            );
        }
        $passign_criteria = json_decode(
            $studentAssignment->enrollment->passing_criteria
        );

        if ($_FILES['file']['name'] != '') {
            // $studentAssignment
            //     ->addMediaFromRequest('file')
            //     ->toMediaCollection('student_assignments', 's3');
            // $newMedia =
            //     count(
            //         $studentAssignment->fresh()?->getMedia(
            //             'student_assignments'
            //         )
            //     ) - 1;

            $file = $request->file('file');

            $fileName = auth()->id() . '_' . time() . '.' . $file->extension();
            $type = $file->getClientMimeType();
            $size = $file->getSize();
            // return $type;
            // $file->storeAs('uploads', $fileName, 'public');

            $file->storeAs('uploads/assignments/submitted', $fileName, 's3');

            $data['client_name'] = $file->getClientOriginalName();
            $data['file_ext'] = $file->getClientOriginalExtension();
            $data['file_name'] = $fileName;
            $data['file_path'] = Storage::disk('s3')->url(
                'uploads/assignments/submitted/'
            );
            $data['file_size'] = $file->getSize();
            $data['file_type'] = $file->getClientMimeType();
            $data['full_path'] = Storage::disk('s3')->url(
                "uploads/assignments/submitted/{$fileName}"
            );
            $data['orig_name'] = $file->getClientOriginalName();

            $data['raw_name'] = $fileName;

            $submit = DB::transaction(function () use (
                $studentAssignment,
                $fileName,
                $data,
                $passign_criteria
            ) {
                if ($studentAssignment->assignment['plagiarism'] == 1) {
                    //Unicheck Related code will go here: Mayukh

                    $uniCheckResult = app(
                        StudentMyCoursesController::class
                    )->checkPlagiarism($fileName, $data);

                    if ($uniCheckResult['responseCode'] == 1) {
                        $pragPer = $uniCheckResult['pragPar'] ?? null;
                        $pragReference =
                            $uniCheckResult['pragref_file'] ?? null;
                        $unicheck_details =
                            $uniCheckResult['unicheck_details'] ?? null;
                        $unicheck_file_details =
                            $uniCheckResult['unicheck_file_details'] ?? null;
                        $unicheck_check_details =
                            $uniCheckResult['unicheck_check_details'] ?? null;

                        Result::query()
                            ->where(
                                'student_id',
                                $studentAssignment->enrollment->student_id
                            )
                            ->where('assignment_id', $studentAssignment->id)
                            ->update(['latest' => Result::DEACTIVE]);

                        $postArr1 = [
                            'student_id' =>
                                $studentAssignment->enrollment->student_id,
                            'assignment_id' => $studentAssignment->id,
                            'plagiarism_result' => $pragPer,
                            'plagiarism_result_file' => $pragReference,
                            'submitted_date' => date('Y-m-d H:i:s', time()),
                            'submitted_file' => Storage::disk('s3')->url(
                                "/uploads/assignments/submitted/{$fileName}"
                            ),
                            'unicheck_details' => $unicheck_details,
                            'unicheck_file_details' => $unicheck_file_details,
                            'unicheck_check_details' => $unicheck_check_details,
                            'is_email_sent' => Result::EMAIL_NOT_SENT,
                            'latest' => Result::ACTIVE,
                            // 'status' => Result::ACTIVE,
                            'evaluator_id' =>
                                $studentAssignment->enrollment->course[
                                    'default_evaluator_id'
                                ], //02-04-2020
                            'bootcamp_id' =>
                                $studentAssignment->enrollment['bootcamp_id']
                        ];

                        if ($pragPer && $pragPer >= 40) {
                            $postArr1['status'] = Result::RESUBMIT;
                        } else {
                            $postArr1['status'] = Result::ACTIVE;
                        }

                        $result = $this->resultRepo->create($postArr1);

                        $res = [
                            'status' => 1,
                            'msg' => 'success'
                        ];
                    } elseif ($uniCheckResult['responseCode'] == 2) {
                        $msg = $uniCheckResult['msg'];
                        $stuMsg = $uniCheckResult['msg'];
                        $fileNamewthExtnsn = $uniCheckResult['fileName'];
                        // $senEmailToAdmin = $this->sendEmailtToAdminAboutUnicheck($msg, $enrollment_no, $assignment_code, $fileNamewthExtnsn);
                        $res = [
                            'status' => 2,
                            'msg' => $stuMsg
                        ];
                    } else {
                        $msg = $uniCheckResult['msg'];
                        $fileNamewthExtnsn = $uniCheckResult['fileName'];
                        // $senEmailToAdmin = $this->sendEmailtToAdminAboutUnicheck($msg, $enrollment_no, $assignment_code, $fileNamewthExtnsn);
                        $res = [
                            'status' => 2,
                            'msg' =>
                                'some technical issue occured. Please try after some time!'
                        ];
                    }
                } else {
                    Result::query()
                        ->where(
                            'student_id',
                            $studentAssignment->enrollment->student_id
                        )
                        ->where('assignment_id', $studentAssignment->id)
                        ->update(['latest' => Result::DEACTIVE]);

                    $postArr1 = [
                        'student_id' =>
                            $studentAssignment->enrollment->student_id,
                        'assignment_id' => $studentAssignment->id,
                        'submitted_date' => date('Y-m-d H:i:s', time()),
                        'submitted_file' => Storage::disk('s3')->url(
                            "/uploads/assignments/submitted/{$fileName}"
                        ),
                        'is_email_sent' => Result::EMAIL_NOT_SENT,
                        'latest' => Result::ACTIVE,
                        'status' => Result::ACTIVE,
                        'evaluator_id' =>
                            $studentAssignment->enrollment->course[
                                'default_evaluator_id'
                            ], //02-04-2020
                        'bootcamp_id' =>
                            $studentAssignment->enrollment['bootcamp_id']
                    ];
                    $result = $this->resultRepo->create($postArr1);

                    $res = [
                        'status' => 1,
                        'msg' => 'success'
                    ];
                }

                if (isset($result)) {
                    if ($passign_criteria) {
                        if (
                            $studentAssignment->assignment->assignment_type ==
                            Assignment::TYPE_SUBJECTIVE
                        ) {
                            for (
                                $i = 0;
                                $i < $studentAssignment->number_of_exercises;
                                $i++
                            ) {
                                $resultScoreArray = [
                                    'result_id' => $result->id,
                                    'serial_number' => $i + 1,
                                    'full_marks' =>
                                        $passign_criteria[0]->perSubMarks
                                ];
                                $this->resultExerciseRepo->create(
                                    $resultScoreArray
                                );
                            }
                        }

                        if (
                            $studentAssignment->assignment->assignment_type ==
                            Assignment::TYPE_WRITTEN
                        ) {
                            for (
                                $i = 0;
                                $i < $studentAssignment->number_of_exercises;
                                $i++
                            ) {
                                $resultScoreArray = [
                                    'result_id' => $result->id,
                                    'serial_number' => $i + 1,
                                    'full_marks' =>
                                        $passign_criteria[0]->perWriMarkrs
                                ];
                                $this->resultExerciseRepo->create(
                                    $resultScoreArray
                                );
                            }
                        }
                    } else {
                        for (
                            $i = 0;
                            $i < $studentAssignment->number_of_exercises;
                            $i++
                        ) {
                            $resultScoreArray = [
                                'result_id' => $result->id,
                                'serial_number' => $i + 1,
                                'full_marks' => 10
                            ];
                            $this->resultExerciseRepo->create(
                                $resultScoreArray
                            );
                        }
                    }

                    $arrUpdateAssignment = [
                        'status' => StudentAssignment::STATUS_SUBMITTED,
                        'submit_counter' =>
                            $studentAssignment->submit_counter - 1,
                        'updated_at' => date('Y-m-d H:i:s')
                    ];

                    // if($pragPer && $pragPer >= 40 ){
                    //     $arrUpdateAssignment['status'] = StudentAssignment::STATUS_RESUBMITTED;
                    // } else {
                    //     $arrUpdateAssignment['status'] = StudentAssignment::STATUS_SUBMITTED;
                    // }

                    $this->studentAssignmentRepo->update(
                        $studentAssignment->id,
                        $arrUpdateAssignment
                    );
                }

                return $res;
            });
            $response = $submit;

            if ($response['status'] == 1) {
                return apiResponse(
                    [],
                    'Assignment submitted successfully',
                    200
                );
            }

            return apiResponse([], $response['msg'], 'error', 403);
        }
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

        // if (
        //     !auth()->user()?->hasRole('super-admin') &&
        //     !auth()->user()?->hasRole('admin')
        // ) {
        //     return apiResponse(
        //         [],
        //         'Only Admin / Super Admin can mark For resubmission',
        //         403
        //     );
        // }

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

            $updateArr['status'] = StudentAssignment::STATUS_ACTIVE;

            if ($studentAssignment->submit_counter <= 3) {
                $updateArr['submit_counter'] =
                    $studentAssignment->submit_counter + 1;
            }

            return $studentAssignment->update($updateArr);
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

    public function studentAssignmentsDashboardData()
    {
        return Cache::remember(
            'dashboard.student_assignments.data',
            60 * 30,
            function () {
                return apiResponse([
                    'total' => $this->studentAssignmentRepo
                        ->allWithOutPagination(['id'])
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
        );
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

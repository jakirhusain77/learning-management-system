<?php

namespace Modules\StudentAssignment\Http\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use League\Csv\Exception;
use League\Csv\Reader;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Requests\EnrollmentCsvImportRequest;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\student;
use Modules\StudentAssignment\Emails\AssignmentResubmit;
use Modules\StudentAssignment\Emails\StudentAssignmentCreated;
use Modules\StudentAssignment\Emails\StudentAssignmentUpdated;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Http\Requests\DestroyMultipleRequest;
use Modules\StudentAssignment\Http\Requests\SubmitStudentAssignmentRequest;
use Modules\StudentAssignment\Http\Requests\UpdateMultipleRequest;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResubmissionResource;
use Modules\StudentAssignment\Jobs\AssignmentCSVDownload;
use Modules\StudentAssignment\Jobs\StudentAssignmentCsvImport;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;
use Throwable;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;
use Modules\Topic\Entities\Topic;
use Modules\Webhook\Events\WebhookTriggered;
use Spatie\Activitylog\Contracts\Activity;
use Spatie\Activitylog\Models\Activity as ModelsActivity;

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
                // $totalBeforeCursor = $this->studentAssignmentRepo->allWithSearchCountWithNextPageCursor(
                //     $cursor->id,
                //     ['*']
                // );
                $id = $cursor->id ?? $cursor->{'student_assignments_view.id'};
                if (!isset($id)) {
                    return abort(500, 'Cursor value is missing ID');
                }
                $totalBeforeCursor = $this->studentAssignmentRepo->allWithSearchCountWithNextPageCursor($id, ['*']);

                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }
            $id = $cursor->id ?? $cursor->{'student_assignments_view.id'};
            if (!isset($id)) {
                return abort(500, 'Cursor value is missing ID');
            }
            $totalAfterCursor = $this->studentAssignmentRepo->allWithSearchCountWithPreviousPageCursor(
                $id,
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
     * @param EnrollmentCsvImportRequest $request
     * @return JsonResponse
     * @throws Exception
     */
    public function import(EnrollmentCsvImportRequest $request): JsonResponse
    {
        try {
            $file = $request->file('file');

            $reader = Reader::createFromString($file->getContent());

            $reader->setHeaderOffset(0);
            Validator::make(
                ['header' => $reader->getHeader()],
                [
                    'header.*' => [
                        'required',
                        'in:Enrollment Code,Topic,Plagiarism,Last Date,Word Count,Download,Type,Tags,Exercises'
                    ]
                ]
            )->validate();

            Validator::make(
                [
                    'enrollment_code' => collect(
                        $reader->fetchColumnByName('Enrollment Code')
                    )->toArray(),
                    'topic' => collect(
                        $reader->fetchColumnByName('Topic')
                    )->toArray(),
                    'plagiarism' => collect(
                        $reader->fetchColumnByName('Plagiarism')
                    )->toArray(),
                    'word_count' => collect(
                        $reader->fetchColumnByName('Word Count')
                    )->toArray(),
                    'download' => collect(
                        $reader->fetchColumnByName('Download')
                    )->toArray(),
                    'type' => collect(
                        $reader->fetchColumnByName('Type')
                    )->toArray(),
                    'last_date' => collect(
                        $reader->fetchColumnByName('Last Date')
                    )->toArray(),
                    'exercises' => collect(
                        $reader->fetchColumnByName('Exercises')
                    )->toArray(),
                    'tags' => collect(
                        $reader->fetchColumnByName('Tags')
                    )->toArray()
                ],
                [
                    'enrollment_code.*' => [
                        'required',
                        'string',
                        'exists:enrollments,enrollment_code'
                    ],
                    'topic.*' => ['required', 'string'],
                    'plagiarism.*' => 'required|in:0,1',
                    'word_count.*' => 'required|integer',
                    'download.*' => 'nullable|url',
                    'type.*' => [
                        'required',
                        Rule::in([
                            Assignment::TYPE_SUBJECTIVE,
                            Assignment::TYPE_WRITTEN
                        ])
                    ],
                    'last_date.*' => ['required'],
                    'exercises.*' => ['required', 'numeric', 'min:1', 'max:10'],
                    'tags.*' => ['required']
                ]
            )->validate();

            $user = auth()->user();
            $fileName =
                $user?->first_name .
                '_' .
                uniqid('ass', false) .
                '_' .
                time() .
                '.' .
                $file->getClientOriginalExtension();

            $file->storeAs('imports/assignments', $fileName, 's3');

            StudentAssignmentCsvImport::dispatch(
                $user,
                $file->getClientOriginalExtension(),
                Storage::disk('s3')->url("imports/assignments/{$fileName}"),
                $file->getContent(),
                $this->topicRepo,
                $this->enrollmentRepo,
                $this->assignmentRepo,
                $this->studentAssignmentRepo,
                $this->tagRepo
            )->onQueue('default_high');
        } catch (ValidationException $e) {
            return $e->failures();
        }
        return apiResponse('', 'Assignments created by import file');
    }

    /**
     * @return JsonResponse
     */
    public function export(): JsonResponse
    {
        $request = request();
        AssignmentCSVDownload::dispatch(
            auth()?->user(),
            $request->all()
            )->onQueue('default_medium');
        return apiResponse('', 'Assignment Csv file exporting started');
    }

    /**
     * @param DestroyMultipleRequest $request
     * @return JsonResponse
     */
    public function destroyMultiple(
        DestroyMultipleRequest $request
    ) {
        $deletedRows =  $this->studentAssignmentRepo->deleteMultipleWhereStatusIsNotSubmitted(
            $request->ids
        );

        $deletedStudentAssignments = StudentAssignment::withTrashed()
            ->where('status', '!=', StudentAssignment::STATUS_SUBMITTED)
            ->where('status', '!=', StudentAssignment::STATUS_EVALUATED)
            ->whereIn('id', $request->ids)->get();

        $assignmentDetails = [];
        $studentAssignmetDetails = [];

        foreach ($deletedStudentAssignments as $deletedStudentAssignment) {
            $assignmentDetails[] = [
                'student_assignment_id' => $deletedStudentAssignment->id,
                'assignment_id' => $deletedStudentAssignment->assignment_id,
            ];
            $studentAssignmetDetails[] = [
                'student_assignment_id' => $deletedStudentAssignment->id,
                'assignment_id' => $deletedStudentAssignment->assignment_id,
                'enrollment_id' => $deletedStudentAssignment->enrollment_id,
            ];
        }

        $user =  auth()->user();
        // Log the activity with accumulated data
        activity()
            //    ->on($studentAssignmentIds)
            ->by(auth()->user())
            ->withProperties([
                'assignment_details' => $assignmentDetails,
            ])
            ->event('Multiple Student Assignments Are Deleted')
            ->log('Multiple Student Assignments Are Deleted');
        
        $this->deleteCorespondingResults($request->ids);
        $this->multipleDeleteFirstAssignmentLog($studentAssignmetDetails);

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
            $studentAssignment = StudentAssignment::find($id);
            if ($studentAssignment !== null) {
                $enrollment = Enrollment::where(
                    'id',
                    $studentAssignment->enrollment_id
                )->first();
                if ($enrollment->package_id == null) {
                    $studentAssignment->update(
                        $request->only([
                            'submission_last_date',
                            'number_of_exercises',
                            'updated_by'
                        ])
                    );
                } else {
                    // if package id exist, then we can neglect submission_last_date
                    $studentAssignment->update(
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
                    new StudentAssignmentUpdated($studentAssignment, $studentAssignment->enrollment->student->full_name, $studentAssignment->enrollment->course->course_name, $request['assignment_topic'])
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
        $assignment = $this->assignmentRepo->create([
            'course_id' => $enrollment['course_id'],
            'assignment_code' => 'AL-' . $enrollment['course_id'],
            'assignment_type' => $request['assignment_type'],
            'number_of_exercises' => $request['number_of_exercises'],
            'topic_id' => $topicId,
            'assignment_download_file' => $request['assignment_download_file'],
            'plagiarism' => Assignment::PLAGIARISM_NO,
            'word_count' => $request['word_count'],
            'package_id' => $enrollment['package_id'],
            'created_by' => $request['created_by']
        ]);

        $assignment->update([
            'assignment_code' =>
            'AL-' . $assignment->course_id . '-' . $assignment->id
        ]);

        return $assignment->fresh();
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
        $studentAssignment = StudentAssignment::create([
            'enrollment_id' => $enrollmentId,
            'assignment_id' => $assignmentId,
            'submit_counter' => 4,
            'submission_last_date' => $request['submission_last_date'],
            'number_of_exercises' => $request['number_of_exercises'],
            'created_by' => $request['created_by']
        ]);
        $studentName = $studentAssignment->enrollment->student->full_name;
        $course_name = $studentAssignment->enrollment->course->course_name;
        $topic_name = $request['assignment_topic'];
        Mail::to($studentAssignment->enrollment->student->email)->queue(
            new StudentAssignmentCreated($studentAssignment,$studentName,$course_name,$topic_name,$topic_name)
        );
        auth()
            ->user()
            ?->notify(
                new \Modules\StudentAssignment\Notifications\StudentAssignmentCreated(
                    auth()->user(),
                    $enrollmentId
                )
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

        if ($request->hasFile('file')) {
            $file = $request->file('file');

            $fileName = auth()->id() . '_' . time() . '.' . $file->extension();

            $filePath = 'uploads/assignments/submitted';

            $file->storeAs($filePath, $fileName, 's3');

            $data['client_name'] = $file->getClientOriginalName();
            $data['file_ext'] = $file->getClientOriginalExtension();
            $data['file_name'] = $fileName;
            $fileS3Path = Storage::disk('s3')->url($filePath . "/{$fileName}");
            $data['file_size'] = $file->getSize();
            $data['file_type'] = $file->getClientMimeType();
            $data['full_path'] = $fileS3Path;
            $data['orig_name'] = $file->getClientOriginalName();

            $data['raw_name'] = $fileName;

            $submit = DB::transaction(function () use (
                $fileS3Path,
                $studentAssignment,
                $fileName,
                $data,
                $passign_criteria
            ) {
                $plagiarism = false; // added because unicheck has been removed
                if ($plagiarism) { // Previously it was [ if ($studentAssignment->assignment['plagiarism'] == 1) { ]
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
                            'evaluation_due_date' => $this->calculateEvaluationDueDate(
                                $studentAssignment->submission_last_date
                            ),
                            'submitted_file' => $fileS3Path,
                            'unicheck_details' => $unicheck_details,
                            'unicheck_file_details' => $unicheck_file_details,
                            'unicheck_check_details' => $unicheck_check_details,
                            'is_email_sent' => Result::EMAIL_NOT_SENT,
                            'latest' => Result::ACTIVE,
                            // 'status' => Result::ACTIVE,
                            'evaluator_id' =>
                            $studentAssignment->enrollment->course['default_evaluator_id'], //02-04-2020
                            'bootcamp_id' =>
                            $studentAssignment->enrollment['bootcamp_id']
                        ];

                        if ($pragPer && $pragPer >= 40) {
                            $postArr1['status'] = Result::RESUBMIT;

                            // UPDATE STUDENT ASSIGNMENT TABLE
                            $arrUpdateAssignment = [
                                'status' =>
                                StudentAssignment::STATUS_RESUBMITTED,
                                'submit_counter' =>
                                $studentAssignment->submit_counter - 1,
                                'updated_at' => date('Y-m-d H:i:s')
                            ];
                            $assignment = StudentAssignment::find($studentAssignment->id);
                            if($assignment){
                                // $submitAssignment = new StudentAssignment();
                                $assignment->id=$studentAssignment->id;
                                $assignment->status=StudentAssignment::STATUS_RESUBMITTED;
                                $assignment->submit_counter=$studentAssignment->submit_counter - 1;
                                $assignment->updated_at=date('Y-m-d H:i:s');
                                $assignment->save();
                            }
                            // $this->update(
                            //     $studentAssignment->id,
                            //     $arrUpdateAssignment
                            // );
                        
                        } elseif (!is_null($pragPer) && $pragPer < 40) {
                            $postArr1['status'] = Result::ACTIVE;

                            // UPDATE STUDENT ASSIGNMENT TABLE
                            $arrUpdateAssignment = [
                                'status' => StudentAssignment::STATUS_SUBMITTED,
                                'submit_counter' =>
                                $studentAssignment->submit_counter - 1,
                                'updated_at' => date('Y-m-d H:i:s')
                            ];
                             $assignment = StudentAssignment::find($studentAssignment->id);
                            if($assignment){
                                // $submitAssignment = new StudentAssignment();
                                $assignment->id=$studentAssignment->id;
                                $assignment->status=StudentAssignment::STATUS_SUBMITTED;
                                $assignment->submit_counter=$studentAssignment->submit_counter - 1;
                                $assignment->updated_at=date('Y-m-d H:i:s');
                                $assignment->save();
                            }
                            $this->triggerAssignmentSubmitEvent($assignment, $studentAssignment->enrollment, 'Assignment.Submit.AP');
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
                        ->update(['latest' => Result::DEACTIVE, 'updated_at' => DB::raw('updated_at')]);

                    $postArr1 = [
                        'student_id' =>
                        $studentAssignment->enrollment->student_id,
                        'assignment_id' => $studentAssignment->id,
                        'submitted_date' => date('Y-m-d H:i:s', time()),
                        'evaluation_due_date' => $this->calculateEvaluationDueDate(
                            $studentAssignment->submission_last_date
                        ),
                        'submitted_file' => Storage::disk('s3')->url(
                            "uploads/assignments/submitted/{$fileName}"
                        ),
                        'is_email_sent' => Result::EMAIL_NOT_SENT,
                        'latest' => Result::ACTIVE,
                        'status' => Result::ACTIVE,
                        'evaluator_id' =>
                        $studentAssignment->enrollment->course['default_evaluator_id'], //02-04-2020
                        'bootcamp_id' =>
                        $studentAssignment->enrollment['bootcamp_id']
                    ];
                    $result = $this->resultRepo->create($postArr1);

                    // UPDATE STUDENT ASSIGNMENT TABLE
                    $arrUpdateAssignment = [
                        'status' => StudentAssignment::STATUS_SUBMITTED,
                        'submit_counter' =>
                        $studentAssignment->submit_counter - 1,
                        'updated_at' => date('Y-m-d H:i:s')
                    ];
                    $assignment = StudentAssignment::find($studentAssignment->id);
                    if($assignment){
                        // $submitAssignment = new StudentAssignment();
                        $assignment->id=$studentAssignment->id;
                        $assignment->status=StudentAssignment::STATUS_SUBMITTED;
                        $assignment->submit_counter=$studentAssignment->submit_counter - 1;
                        $assignment->updated_at=date('Y-m-d H:i:s');
                        $assignment->save();
                    }
                    $this->triggerAssignmentSubmitEvent($assignment, $studentAssignment->enrollment, 'Assignment.Submit.AP');

                    $res = [
                        'status' => 1,
                        'msg' => 'success'
                    ];
                }
                 $userId=auth()->user()->id;
                 $user=User::where('id',$userId)->select('full_name','email')->first();
                ModelsActivity::create([
                    'log_name' => 'Student Assignment Submission',
                    'description' => $user->full_name.' has submitted student assignment successfully on behalf of student  for this enrollment with assignment id '. $studentAssignment->id,
                    'subject_type' => Enrollment::class,
                    'event' =>  'Assignment Submitted',
                    'subject_id' => $studentAssignment->enrollment->id,
                    'causer_type' => User::class,
                    'causer_id' =>  $userId,
                    'properties' => null,
                ]);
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
                                    $passign_criteria[0]->perSubMarks > 0
                                        ? $passign_criteria[0]->perSubMarks
                                        : 10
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
                                    $passign_criteria[0]->perWriMarkrs > 0
                                        ? $passign_criteria[0]->perWriMarkrs
                                        : 10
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
                }

                return $res;
            });
            $response = $submit;
            // \Log::info('response'.$response);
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
    ): mixed {
        Validator::make($request->all(), [
            'result_id' => ['required', 'exists:results,id'],
            'reason' => ['required'],
            'feedback' => ['string']
        ])->validate();

        if (
            $studentAssignment->status == StudentAssignment::STATUS_SUBMITTED ||
            ($studentAssignment->status ==
                StudentAssignment::STATUS_RESUBMITTED &&
                $studentAssignment->assignment->plagiarism == 1)
        ) {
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
                    'resubmission_feedback' => $request['feedback'] ?? null,
                    'updated_by' => auth()->user()->id
                ]);

                $updateArr['status'] = StudentAssignment::STATUS_ACTIVE;

                $updateArr['updated_by'] = auth()->user()->id;

                if ($studentAssignment->submit_counter <= 3) {
                    $updateArr['submit_counter'] =
                        $studentAssignment->submit_counter + 1;
                }
                if($request['feedback']){
                $this->triggerAssignmentResubmitEvent($studentAssignment->assignment, $studentAssignment->enrollment, 'Assignment.Resubmit.AP',$request['feedback']);
                } else{
                $this->triggerAssignmentResubmitEvent($studentAssignment->assignment, $studentAssignment->enrollment, 'Assignment.Resubmit.AP');

                }
                return $studentAssignment->update($updateArr);
            });
            //    $studentId=Result::pluck('student_id','id');
            //    $email = Student::where('id',  $studentId)->value('email');
            $assignmentCode = $studentAssignment->assignment->assignment_code;
            $studentName = $studentAssignment->enrollment->student->full_name;
            $courseName = $studentAssignment->enrollment->course->course_name;
            Mail::to($studentAssignment->enrollment->student->email)->queue(
                new AssignmentResubmit($assignmentCode,$studentName,$courseName)
             );
            $userId=auth()->user()->id;
            $user=User::where('id',$userId)->select('full_name','email')->first();
           ModelsActivity::create([
               'log_name' => 'Student Assignment Resubmission',
               'description' => $user->full_name.' has resubmitted student assignment successfully for this enrollment with assignment id '. $studentAssignment->id,
               'subject_type' => Enrollment::class,
               'event' =>  'Assignment Resubmitted By Admin',
               'subject_id' => $studentAssignment->enrollment->id,
               'causer_type' => User::class,
               'causer_id' =>  $userId,
               'properties' => null,
           ]);
            return $resubmitData
                ? apiResponse(
                    $resubmitData,
                    'Assignment status changed to re-submit successfully',
                    200
                )
                : apiResponse([], 'Some Error Occurred', 500);
        }
        return apiResponse(
            [],
            'Can not re-submit a non submitted assignment',
            403
        );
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

    /**
     * @param $submissionLastDate
     * @return string
     */
    private function calculateEvaluationDueDate($submissionLastDate): string
    {
        $submissionLastDate = Carbon::make($submissionLastDate);

        if ($submissionLastDate?->gt(today())) {
            return $submissionLastDate->addDays(7)->format('Y-m-d 23:59:59');
        }

        return today()
            ->addDays(7)
            ->format('Y-m-d 23:59:59');
    }

    /**
     * @param $studentAssignment
     */
    public function deleteFirstAssignmentLog($studentAssignment)
    {
        if ($studentAssignment->assignment->assignment_type !== Assignment::TYPE_SUBJECTIVE) {
            return; // No need to proceed further if not a subjective assignment
        }

        $firserAssignmentLog = FirstAssignmentSendLog::where('enrollment_id', $studentAssignment->enrollment_id)
            ->where('assignment_id', $studentAssignment->id)
            ->first();

        if (!$firserAssignmentLog) {
            return; // No need to proceed further if no first assignment log found
        }

        $alternativeSubjectiveAssignment = StudentAssignment::with(['assignment' => function ($query) {
            $query->where('assignment_type', Assignment::TYPE_SUBJECTIVE);
        }])
            ->whereHas('assignment', function ($query) {
                $query->where('assignment_type', Assignment::TYPE_SUBJECTIVE);
            })
            ->where('enrollment_id', $studentAssignment->enrollment_id)
            ->orderBy('id', 'asc')
            ->offset(1)
            ->limit(1)
            ->first();

        if (!$alternativeSubjectiveAssignment) {
            $firserAssignmentLog->delete();
            return; // No alternative assignment, so delete the first assignment log and return
        }

        // Replace with the alternative subjective assignment
        FirstAssignmentSendLog::where('id', $firserAssignmentLog->id)
            ->update([
                'assignment_id' => $alternativeSubjectiveAssignment->id,
                'first_assignment_send_at' => $alternativeSubjectiveAssignment->created_at->format('Y-m-d'),
            ]);
    }

    public function multipleDeleteFirstAssignmentLog($studentAssignmetDetails)
    {
        $assignmentCollection = collect($studentAssignmetDetails);
        $assignmentIds = $assignmentCollection->pluck('assignment_id')->toArray();
        $enrollmentIds = $assignmentCollection->pluck('enrollment_id')->toArray();
        $studentAssignmentIds = $assignmentCollection->pluck('id')->toArray();


        $subjectiveAssignments = Assignment::where('assignment_type', Assignment::TYPE_SUBJECTIVE)
            ->whereIn('id', $assignmentIds)
            ->pluck('id');

        $existEnrollmentIds = FirstAssignmentSendLog::whereIn('enrollment_id', $enrollmentIds)
            ->whereIn('assignment_id', $studentAssignmentIds)
            ->get();

        if (count($existEnrollmentIds) > 0) {
            foreach ($existEnrollmentIds as $existEnrollmentId) {

                $alternativeSubjectiveAssignment = StudentAssignment::with(['assignment' => function ($query) {
                    $query->where('assignment_type', Assignment::TYPE_SUBJECTIVE);
                }])
                    ->whereHas('assignment', function ($query) {
                        $query->where('assignment_type', Assignment::TYPE_SUBJECTIVE);
                    })
                    ->where('enrollment_id', $existEnrollmentId->enrollment_id)
                    ->orderBy('id', 'asc')
                    ->offset(1)
                    ->limit(1)
                    ->first();

                if ($alternativeSubjectiveAssignment) {
                    FirstAssignmentSendLog::where('id', $existEnrollmentId->id)
                        ->update([
                            'assignment_id' => $alternativeSubjectiveAssignment->id,
                            'first_assignment_send_at' => $alternativeSubjectiveAssignment->created_at->format('Y-m-d'),
                        ]);
                } else {
                    $existEnrollmentId->delete();
                }
            }
        }
    }


    /**
     * @param studentAssignemntIds
     * @return void
     * this function will delete all the coresponding results of the student assignments
     */
     public function deleteCorespondingResults($studentAssignmentIds)
     {
        $studentAssignmentIds = (array) $studentAssignmentIds;

         $results = Result::whereIn('assignment_id', $studentAssignmentIds)->get();
 
         foreach ($results as $result) {
             $result->delete();
         }
 
     }

     public function activity($id): mixed
    {
        if (!$this->studentAssignmentRepo->findById($id)) {
            return apiResponse([], 'StudentAssignment Not Found', 'error', 404);
        }
        return $this->logOfAssignment(
            $id,
            ['id', 'description', 'causer_id', 'event', 'created_at']
        );
    }

    public function triggerStudentAssignmentEvent($assignment,$enrollment,$event)
    {
        $topicId = $assignment->topic_id;
        
        $topicName = Topic::where('id',$topicId)->pluck('title')->toArray();
        
        $topic = implode(', ', $topicName);
        // dd($topic);
        event(new WebhookTriggered($event, [
            'type' => 'ap_assignment',
            'actionType' => 'New Assignment Assigned',
            'actionDescription' =>'Student has been assigned a new assignment on the Assignment Portal by "' . auth()->user()->full_name . '" with topic name: "' . $topic . '" for Course: "' . $enrollment?->course->course_name . '" and Batch: "' . $enrollment?->batch?->batch_date . '"',
            'student' => $enrollment->student,
            'enrollmentId' => $enrollment->id,
            'timestamp' => now(),
            'display_json' => [
                "topic_name" => $topicName,
                "type" => $assignment?->assignment_type,
                "exercise" => $assignment?->number_of_exercises,
                'submission_last_date' => $assignment?->submission_last_date
            ]
        ]));
    }

    public function triggerAssignmentSubmitEvent($assignment, $enrollment,$event)
    {
        // dd($assignment);
        $topicId = Assignment::where('id',$assignment->assignment_id)->get('topic_id');
        // dd($topicId);
        $topicName = Topic::whereIn('id',$topicId)->pluck('title')->implode(', ');
        // dd($topicName);
        event(new WebhookTriggered($event, [
            'type' => 'ap_assignment',
            'actionType' => 'Assignment Submitted By Admin',
            // 'actionDescription' => "Assignment Submitted on the assignment portal with Assignment Id " . $assignment->assignment_id . " and topic name: " . $topicName . " for Course: " . $enrollment?->course->course_name . " and Batch: " . $enrollment?->batch->batch_date,
            'actionDescription' => '"' .auth()->user()->full_name .'" has submitted student assignment on behalf of student with assignment id "' . $assignment->id . '" and topic name: "' . $topicName . '" for Course: "' . $enrollment?->course->course_name . '" and Batch: "' . $enrollment?->batch?->batch_date . '"',
            'student' => $enrollment->student,
            'enrollmentId' => $enrollment->id,
            'timestamp' => now(),
            'display_json' => [
                "topic_name" => $topicName,
                "type" => $assignment->assignment_type,
                "exercise" => $assignment->number_of_exercises
            ]
        ]));
    }
    
    public function triggerAssignmentResubmitEvent($assignment, $enrollment, $event,$feedback = null)
    {
        // dd($assignment);
        $topicId = $assignment->topic_id;
        // dd($topicId);
        $topicName = Topic::where('id', $topicId)->pluck('title')->implode(', ');
        // dd($topicName);
        if($feedback == null)
        {
            $displayJson = [
                "topic_name" => $topicName,
                "type" => $assignment->assignment_type,
                "exercise" => $assignment->number_of_exercises,
            ];
        }
        else{
            $displayJson = [
                "topic_name" => $topicName,
                "type" => $assignment->assignment_type,
                "exercise" => $assignment->number_of_exercises,
                "comment" => $feedback,
                "commented_by" => auth()->user()->full_name .' (' . auth()->user()->email . ')',
                "commented_at" => now()
            ];
        }
        event(new WebhookTriggered($event, [
            'type' => 'ap_assignment',
            'actionType' => 'Assignment Resubmitted',
            'actionDescription' => '"' . auth()->user()->full_name . '" has changed the assignment status to resubmit for assignment id "' . $assignment->id . '" with topic name: "' . $topicName . '" for Course: "' . $enrollment?->course->course_name . '" and Batch: "' . $enrollment?->batch?->batch_date . '"',
            'student' => $enrollment->student,
            'enrollmentId' => $enrollment->id,
            'timestamp' => now(),
            'display_json' => $displayJson

        ]));
    }

    public function triggerDeleteAssignmentEvent($studentAssignment,$event)
    {
        $topicId = $studentAssignment->assignment->topic_id;

        $topicName = Topic::where('id', $topicId)->pluck('title')->implode(', ');
        
        event(new WebhookTriggered($event, [
            'type' => 'ap_assignment',
            'actionType' => 'Assignment Deleted',
            'actionDescription' => '"' . auth()->user()->full_name . '" has deleted assignment with assignment id "' . $studentAssignment->assignment->id . '" and topic name: "' . $topicName . '" for Course: "' . $studentAssignment->enrollment->course->course_name . '" and Batch: "' . $studentAssignment->enrollment?->batch?->batch_date . '"',
            'student' => $studentAssignment->enrollment->student,
            'enrollmentId' => $studentAssignment->enrollment->id,
            'timestamp' => now(),
            'display_json' => [
                "topic_name" => $topicName,
                "type" => $studentAssignment->assignment->assignment_type,
                "exercise" => $studentAssignment->assignment->number_of_exercises
            ]
        ]));
    }

    public function triggerUpdateAssignmentEvent($studentAssignment,$event)
    {
        $topicId = $studentAssignment->assignment->topic_id;
        $topicName = Topic::where('id', $topicId)->pluck('title')->implode(', ');
        event(new WebhookTriggered($event, [
            'type' => 'ap_assignment',
            'actionType' => 'Assignment Updated',
            'actionDescription' => '"' . auth()->user()->full_name . '" has updated assignment with assignment id "' . $studentAssignment->assignment->id . '" and topic name: "' . $topicName . '" for Course: "' . $studentAssignment->enrollment->course->course_name . '" and Batch: "' . $studentAssignment->enrollment?->batch?->batch_date . '"',
            'student' => $studentAssignment->enrollment->student,
            'enrollmentId' => $studentAssignment->enrollment->id,
            'timestamp' => now(),
            'display_json' => [
                "topic_name" => $topicName,
                "type" => $studentAssignment->assignment->assignment_type,
                "exercise" => $studentAssignment->assignment->number_of_exercises
            ]
        ]));
    }
}
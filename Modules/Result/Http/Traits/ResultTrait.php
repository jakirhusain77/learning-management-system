<?php

namespace Modules\Result\Http\Traits;

use App\Models\User;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use League\Flysystem\FileNotFoundException;
use Modules\Assignment\Entities\Assignment;
use Modules\Course\Entities\Course;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\Result\Emails\ResultSendMail;
use Modules\Result\Entities\Result;
use Modules\Result\Http\Resources\EvaluatorDetailsResource;
use Modules\Result\Jobs\ResultCSVExport;
use Modules\Result\Jobs\ResultZipDownloadJob;
use Modules\Result\Notifications\ResultEvaluated;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Webhook\Events\WebhookTriggered;
use Response;
use Spatie\Activitylog\Models\Activity;

trait ResultTrait
{
    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->resultRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                 abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->resultRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->resultRepo->allWithSearchCountWithPreviousPageCursor(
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

    public function export()
    {
        $request = request();
        $user = Auth::user();

        ResultCSVExport::dispatch($user, $request?->all())->onQueue(
            'default_high'
        );
        return apiResponse('', 'Result Csv file exporting started', 'success');
    }

    /**
     * @param Result $result
     * @return JsonResponse|\Illuminate\Http\Response
     * @throws \Illuminate\Contracts\Filesystem\FileNotFoundException
     */
    public function downloadFile(
        Result $result
    ): \Illuminate\Http\Response|JsonResponse {
        $path = Str::after(
            $result->submitted_file,
            'https://' .
                env('AWS_BUCKET') .
                '.s3.' .
                env('AWS_DEFAULT_REGION') .
                '.amazonaws.com/'
        );

        try {
            $fileMetaData = Storage::disk('s3')->getMetadata($path);
        } catch (FileNotFoundException $e) {
            return response()->json(
                [
                    'message' => 'File not found.'
                ],
                404
            );
        }

        if ($fileMetaData === false || !is_array($fileMetaData)) {
            // Handle the error, e.g., log it, throw an exception, etc.
            return response()->json(
                [
                    'message' => 'Failed to retrieve metadata for the file.'
                ],
                404
            );
        }

        $headers = [
            'Content-Type' => $fileMetaData['mimetype'],

            'Content-Disposition' =>
            'attachment; filename="' .
                $result->student->full_name .
                '_' .
                $result->assignment_id .
                '_' .
                $fileMetaData['filename'] .
                '.' .
                $fileMetaData['extension'] .
                '"'
        ];

        return Response::make(Storage::disk('s3')->get($path), 200, $headers);
    }

    /**
     * @return JsonResponse
     */
    public function download(): JsonResponse
    {
        ResultZipDownloadJob::dispatch(
            auth()->user(),
            $this->resultRepo
        )->onQueue('default_medium');
        return apiResponse([], 'Zipping started');
    }

    public function getDefaultEvaluatorDetails($id): ?array
    {
        return $this->userRepo
            ->findById($id)
            ?->only('id', 'first_name', 'last_name');
    }

    public function createResult($request)
    {
        $this->validateCreateRequest($request->all());
        return DB::transaction(function () use ($request) {
            $request->request->add([
                // 'submitted_date' => today()->format('Y-m-d'),
                'submitted_date' => date('Y-m-d H:i:s', time()),
                'evaluation_due_date' => date(
                    'Y-m-d 23:59:59',
                    strtotime('+7 days')
                )
                // 'evaluation_due_date' => today()
                //     ->addDays(7)
                //     ->format('Y-m-d')
            ]);
            $result = $this->resultRepo->create(
                $request->only([
                    'student_id',
                    'assignment_id',
                    'submitted_date',
                    'submitted_file',
                    'evaluation_due_date'
                ])
            );

            // Adding the default evaluators
            if (
                $result->student_assignment->assignment->assignment_type ===
                Assignment::TYPE_SUBJECTIVE
            ) {
                $result->update([
                    'evaluator_id' =>
                    $result->student_assignment->assignment->course
                        ->default_evaluator_id
                ]);
            } else {
                $result->update([
                    'evaluator_id' =>
                    $result->student_assignment->assignment->course
                        ->default_written_evaluator_id
                ]);
            }
            for (
                $i = 0;
                $i < $result->student_assignment->number_of_exercises;
                $i++
            ) {
                $this->resultExerciseScoreRepo->create([
                    'result_id' => $result->id,
                    'obtain_marks' => null,
                    'serial_number' => $i + 1,
                    'full_marks' =>
                    $request['total_marks'] > 0
                        ? $request['total_marks']
                        : 10
                ]);
            }
            if (
                $request->has('plagiarism_result') &&
                $request['plagiarism_result'] > 40
            ) {
                $result->update(['status' => Result::RESUBMIT]);
                $result->student_assignment()->update([
                    'status' => StudentAssignment::STATUS_RESUBMITTED
                ]);
            }
            // add activity log for result add
            $userId = auth()->user()->id;
            Activity::create([
                'log_name' => 'Result  creation',
                'description' => 'Result is created',
                'subject_type' => Result::class,
                'event' =>  'Result is created',
                'subject_id' => $result->id,
                'causer_type' => null,
                'causer_id' =>  $userId,
                'properties' => null,
            ]);

            return $result;
        });
    }

    /**
     * @param array $data
     * @return array
     */
    protected function validateCreateRequest(array $data): array
    {
        return Validator::make($data, [
            'student_id' => ['required', 'exists:students,id'],
            'assignment_id' => ['required', 'exists:student_assignments,id'],
            'plagiarism_result' => ['nullable', 'integer', 'min:1', 'max:100'],
            'plagiarism_result_file' => [
                'required_with:plagiarism_result',
                'url'
            ],
            'submitted_file' => ['required', 'url']
        ])->validate();
    }

    /**
     * @param Course $course
     * @return JsonResponse
     */
    public function getAllEvaluatorDetails(Course $course): JsonResponse
    {
        $courseMappedEvaluators = $course->evaluators->pluck('evaluator_id');
        $courseMappedEvaluators->push(
            $course->default_evaluator_id,
            $course->default_written_evaluator_id
        );

        $evaluators = User::query()
            ->withCount([
                'evaluator_results as pending_assignments' => function (
                    $query
                ) {
                    $query
                        ->where(function ($query) {
                            $query
                                ->where('status', '=', Result::ACTIVE)
                                ->orWhere('status', '=', Result::RESUBMIT);
                        })
                        ->where(
                            'evaluation_due_date',
                            '>',
                            now()->format('Y-m-d')
                        );
                },
                'evaluator_results as total_assignment' => function ($query) {
                    $query->where('latest', 1);
                },
                'evaluator_results as backlog_assignments' => function (
                    $query
                ) {
                    $query
                        ->where(function ($query) {
                            $query
                                ->where('status', '=', Result::ACTIVE)
                                ->orWhere('status', '=', Result::RESUBMIT);
                        })
                        ->whereDate(
                            'evaluation_due_date',
                            '<',
                            now()->format('Y-m-d')
                        );
                }
            ])
            ->whereIn('id', $courseMappedEvaluators->unique()->toArray())
            ->get()
            ->map(function ($item) {
                return [
                    'pending_assignment' => $item['pending_assignments'],
                    'backlog_assignment' => $item['backlog_assignments'],
                    'total_assignment' => $item['total_assignment'],
                    'evaluator' => EvaluatorDetailsResource::make(
                        Arr::except($item, [
                            'total_assignment',
                            'pending_assignments',
                            'backlog_assignments'
                        ])
                    )
                ];
            })
            ->toArray();

        return apiResponse($evaluators, 'Successful');
    }

    /**
     * @param $evaluator_id
     * @return array
     */
    public function getEvaluatorPendingDetails($evaluator_id): array
    {
        $data['evaluator'] = EvaluatorDetailsResource::make(
            $this->userRepo->findById($evaluator_id)
        );
        $data['pending_assignment'] = $this->resultRepo->getEvaluatorPendingAssignment($evaluator_id);
        $data['backlog_assignment'] = $this->resultRepo->getEvaluatorBacklogAssignment($evaluator_id);

        $data['total_assignment'] = $this->resultRepo->getEvaluatorTotalAssignment($evaluator_id);

        return $data;
    }

    /**
     * @param $result_id
     * @param Request $request
     * @return JsonResponse
     */
    public function assignEvaluatorSingle(
        Request $request,
        $result_id
    ): JsonResponse {
        Validator::make($request->all(), [
            'evaluator_id' => ['required', 'exists:users,id']
        ])->validate();

        if ($request['change_all']) {
            $result = $this->resultRepo->findById($result_id);

                if ($result !== null && $result->evaluator_id) {
                    $update = $this->resultRepo->assignEvaluatorSingle(
                        $result->evaluator_id,
                        $request['evaluator_id']
                    );
                }
            if ($update) {
                return apiResponse(
                    [$update],
                    'All pending Assignments assigned to new Evaluator successfully',
                    'success'
                );
            }
        }

        $update = $this->resultRepo->update($result_id, [
            'evaluator_id' => $request['evaluator_id']
        ]);

        if ($update) {
            return apiResponse(
                [$update],
                'Assignment assigned to new Evaluator successfully',
                'success'
            );
        }

        return apiResponse([], 'Something went Wrong', 500);
    }

    /**
     * @param Request $request
     * @return mixed
     */
    public function assignEvaluatorRoundRobin(Request $request): mixed
    {
        Validator::make($request->all(), [
            'evaluator_id' => ['required', 'array', 'exists:users,id'],
            'result_id' => [
                'required_without:current_cond',
                'array',
                'exists:results,id'
            ],
            'current_cond' => ['required_without:result_id']
        ])->validate();

        $result_ids = [];

        if ($request['current_cond'] && !request('course_id')) {
            return apiResponse(
                [],
                'Please add filter / search conditions',
                403
            );
        }

        $totalEvaluator = count($request['evaluator_id']);

        if ($request['current_cond']) {
            $ids = $this->resultRepo->allResultIds();
            foreach ($ids as $id) {
                $result_ids[] = $id['id'];
            }

            $evaluatorAssignments = [];
            foreach ($result_ids as $i => $resultId) {
                $evalIndex = $i % $totalEvaluator;
                $evaluatorId = $request['evaluator_id'][$evalIndex];
                $evaluatorAssignments[$evaluatorId][] = $resultId;
            }

            $response = [];
            foreach ($evaluatorAssignments as $evaluatorId => $ids) {
                $updated = Result::whereIn('id', $ids)->update(['evaluator_id' => $evaluatorId]);
                $response[] = ['evaluator_id' => $evaluatorId, 'updated_count' => $updated, 'result_ids' => $ids];
            }

            return apiResponse(
                [$response],
                'Successfully Added evaluators to assignments',
                'success'
            );
        }

        $evaluatorAssignments = [];
        foreach ($request['result_id'] as $i => $val) {
            $evalIndex = $i % $totalEvaluator;
            $evaluatorId = $request['evaluator_id'][$evalIndex];
            $evaluatorAssignments[$evaluatorId][] = $val;
        }

        $response = [];
        foreach ($evaluatorAssignments as $evaluatorId => $ids) {
            $updated = Result::whereIn('id', $ids)->update(['evaluator_id' => $evaluatorId]);
            $response[] = ['evaluator_id' => $evaluatorId, 'updated_count' => $updated, 'result_ids' => $ids];
        }

        return apiResponse(
            [$response],
            'Successfully Added evaluators to assignments',
            'success'
        );
    }

    /**
     * @param Result $result
     * @return mixed
     */
    public function addToFeatureList(Result $result): mixed
    {
        $course = $result->student_assignment->enrollment->course->only('id');
        $batch = $result->student_assignment->enrollment->batch->only('id');
        $assignment_id = $result->assignment_id;
        $topic = $result->student_assignment->assignment->topic->only('id');

        $fetchFeaturedResult = $this->courseFeaturedAssignmentMappingRepo->getDuplicatFeatureResultId(
            $topic['id'],
            $course['id'],
            $batch['id']
        );
        if ($fetchFeaturedResult != '[]') {
            $this->resultRepo->update($fetchFeaturedResult[0]->result_id, [
                'feature_assignment' => 0
            ]);
            $this->resultRepo->update($result->id, [
                'feature_assignment' => 1
            ]);

            $updateFeature = $this->courseFeaturedAssignmentMappingRepo->update(
                $fetchFeaturedResult[0]->id,
                [
                    'result_id' => $result->id,
                    'assignment_id' => $assignment_id,
                    'created_by' => auth()->user()->id
                ]
            );

            return apiResponse($updateFeature, 'Successfully Added', 'success');
        }

        $this->resultRepo->update($result->id, [
            'feature_assignment' => 1
        ]);

        $add = $this->courseFeaturedAssignmentMappingRepo->create([
            'course_id' => $course['id'],
            'batch_id' => $batch['id'],
            'result_id' => $result->id,
            'assignment_id' => $assignment_id,
            'status' => 1,
            'created_by' => auth()->user()->id,
            'topic_id' => $topic['id']
        ]);

        return apiResponse($add, 'Successfully Added', 'success');
    }

    /**
     * @param Result $result
     * @return mixed
     */
    public function removeFromFeatureList(Result $result): mixed
    {
        $topic = $result->student_assignment->assignment->topic->only('id');
        $course = $result->student_assignment->assignment->course->only('id');
        $batch = $result->student_assignment->enrollment->batch->only('id');

        $fetchFeaturedResult = $this->courseFeaturedAssignmentMappingRepo->getDuplicatFeatureResultId(
            $topic,
            $course,
            $batch
        );
        if ($fetchFeaturedResult != '[]') {
            $this->resultRepo->update($result->id, [
                'feature_assignment' => 0
            ]);

            $updateFeature = $this->courseFeaturedAssignmentMappingRepo->update(
                $fetchFeaturedResult[0]->id,
                [
                    'status' => 0,
                    'updated_by' => auth()->user()->id
                ]
            );

            return apiResponse(
                $updateFeature,
                'Successfully Removed',
                'success'
            );
        }

        return apiResponse([], 'Error Occured');
    }

    public function sendMail(Result $result): JsonResponse
    {
        $scores = $result
            ->resultExerciseScores()
            ->get(['serial_number', 'obtain_marks']);

        $data = [
            'studentName' => $result->student->full_name,
            'studentEmailID' => $result->student->email,
            'resultCode' => $result->assignment_id,
            'courseName' => $result->student_assignment->enrollment->course->course_name,
            'batchName' => $result->student_assignment->enrollment?->batch?->batch_date,
            'resultTopic' =>
            $result->student_assignment->assignment->topic->title,
            'enrollment_no' =>
            $result->student_assignment->enrollment->enrollment_code,
            'submitteDate' => $result->submitted_date,
            'feedbackToStudent' => $result->feedback_to_student,
            'scores' => $scores
        ];

        Mail::to($result->student->email)->cc(env('ADMIN_EMAIL_ID'))->queue(
            new ResultSendMail(data: $data)
        );

        $result->student->notify(
            new ResultEvaluated($result->assignment_id, auth()->user())
        );
        auth()
            ->user()
            ?->notify(
                new ResultEvaluated($result->assignment_id, auth()->user())
            );
        $result->update([
            'is_email_sent' => Result::EMAIL_SENT,
            'is_review_done' => Result::REVIEW_DONE,
            'status' => Result::EVALUATED,
            'evaluation_date' => now()
        ]);
        $this->triggerResultEvaluationEvent($result, 'Result Evaluated');
        $result->student_assignment->update([
            'status' => StudentAssignment::STATUS_EVALUATED
        ]);

        app(CourseCompletionMasterController::class)->marksheetCalculation(
            $result->student_assignment->enrollment
        );
        return apiResponse('', 'Mail Send Successfully');
    }

    public function activity($id): mixed
    {
        if (!$this->resultRepo->findById($id)) {
            return apiResponse([], 'Result Not Found', 'error', 404);
        }
        return $this->logOfResult(
            $id,
            ['id', 'description', 'causer_id', 'event', 'created_at']
        );
    }

    public function triggerResultEvaluationEvent($result, $event)
    {
        $resultExerciseScores = $result->resultExerciseScores->pluck('obtain_marks');
        event(new WebhookTriggered($event, [
            'type' => 'ap_result',
            'actionType' => 'Result Evaluated',
            'actionDescription' => 'Result evaluated for topic "' . $result->student_assignment->assignment->topic->title . '" for Course: "' . $result->student_assignment->enrollment->course->course_name . '" and Batch: "' . $result->student_assignment->enrollment?->batch?->batch_date . '"' . ' by "' . auth()->user()->full_name . '"(' . auth()->user()->email . ')',
            'student' => $result->student,
            'enrollmentId' => $result->student_assignment->enrollment->id,
            'display_json' => [
                "submitted_file" => $result?->submitted_file,
                "feedback_file" => $result->feedback_file ?? null,
                "result_exercise_score" => $resultExerciseScores->implode(',') ?? null,
                'submitted_date' => $result->submitted_date ?? null
            ],
            'timestamp' => now(),
        ]));
    }
}

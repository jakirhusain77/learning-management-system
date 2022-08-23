<?php

namespace Modules\Result\Http\Traits;

use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Excel;
use Modules\Assignment\Entities\Assignment;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\Result\Emails\ResultSendMail;
use Modules\Result\Entities\Result;
use Modules\Result\Exports\ResultExport;
use Modules\Result\Http\Resources\EvaluatorDetailsResource;
use Modules\Result\Http\Resources\ResultCourseEvaluatorMappingResourse;
use Modules\Result\Jobs\ResultCSVDownload;
use Modules\Result\Jobs\ResultCSVExportStarted;
use Modules\Result\Jobs\ResultZipDownloadJob;
use Modules\Result\Notifications\ResultEvaluated;
use Modules\Result\Notifications\ResultZipStarted;
use Modules\StudentAssignment\Entities\StudentAssignment;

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
                return abort(500, 'Cursor value tempered');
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
        $filename = 'results-' . time() . request()?->user()->id . '.csv';

        $data['user_name'] = auth()->user()->full_name;
        $data['csv_from_listing'] = 'Result';
        $data['subject1'] = 'Result CSV Export Started';
        $data['subject2'] = 'Result CSV Export file Download';
        $data['file_name'] = $filename;
        $data['path'] = Storage::disk('s3')->url(
            "exports/tmp/results/{$filename}"
        );

        ResultCSVExportStarted::dispatch($data, auth()->user());

        $this->excel
            ->queue(new ResultExport(), "exports/tmp/results/{$filename}", 's3')
            ->chain([new ResultCSVDownload(request()?->user(), $data)]);
        return apiResponse('', 'Result Csv file exporting started', 'success');
    }

    /**
     * @return JsonResponse
     */
    public function download(): JsonResponse
    {
        auth()
            ->user()
            ?->notify(new ResultZipStarted());
        ResultZipDownloadJob::dispatch(auth()->user(), $this->resultRepo);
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
                'submitted_date' => today()->format('Y-m-d'),
                'evaluation_date' => today()
                    ->addDays(7)
                    ->format('Y-m-d')
            ]);
            $result = $this->resultRepo->create(
                $request->only([
                    'student_id',
                    'assignment_id',
                    'submitted_date',
                    'submitted_file',
                    'evaluation_date'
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
                    'full_marks' => $request['total_marks']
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
     * @param $course_id
     * @return JsonResponse
     */
    public function getAllEvaluatorDetails($course_id): JsonResponse
    {
        $evaluator_ids = [];
        $evaluator_details = [];

        $course = $this->courseRepo
            ->findById($course_id)
            ->only('default_evaluator_id', 'default_written_evaluator_id');

        $mappedEvaluator = ResultCourseEvaluatorMappingResourse::collection(
            $this->courseEvaluatorMappingRepo->allWithSpecificCourseWithOutPagination(
                $course_id
            )
        );

        array_push(
            $evaluator_ids,
            $course['default_evaluator_id'],
            $course['default_written_evaluator_id']
        );

        foreach ($mappedEvaluator as $val) {
            array_push($evaluator_ids, $val['evaluator_id']);
        }
        $evaluator_ids = array_unique($evaluator_ids);

        foreach ($evaluator_ids as $id) {
            $evaluator_details[] = $this->getEvaluatorPendingDetails($id);
        }

        return apiResponse($evaluator_details, 'Successfull', 'success');
    }

    /**
     * @param $evaluator_id
     * @return mixed
     */
    public function getEvaluatorPendingDetails($evaluator_id): mixed
    {
        $data['evaluator'] = EvaluatorDetailsResource::make(
            $this->userRepo->findById($evaluator_id)
        );
        $data[
            'pending_assignment'
        ] = $this->resultRepo->getEvaluatorPendingAssignment($evaluator_id);
        $data[
            'backlog_assignment'
        ] = $this->resultRepo->getEvaluatorBacklogAssignment($evaluator_id);

        $data[
            'total_assignment'
        ] = $this->resultRepo->getEvaluatorTotalAssignment($evaluator_id);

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

            if ($result !== null) {
                if ($result->evaluator_id) {
                    $update = $this->resultRepo->assignEvaluatorSingle(
                        $result->evaluator_id,
                        $request['evaluator_id']
                    );
                }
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

            $i = 0;
            $response = [];
            foreach ($result_ids as $res => $val) {
                $evalIndex = $i % $totalEvaluator;
                $updateArray = [
                    'evaluator_id' => $request['evaluator_id'][$evalIndex]
                ];
                $response[] = $this->resultRepo->update($val, $updateArray);

                $i++;
            }

            return apiResponse(
                [$response],
                'Successfully Added evaluators to assignments',
                'success'
            );
        }

        $i = 0;
        $response = [];
        foreach ($request['result_id'] as $res => $val) {
            $evalIndex = $i % $totalEvaluator;
            $updateArray = [
                'evaluator_id' => $request['evaluator_id'][$evalIndex]
            ];
            $response[] = $this->resultRepo->update($val, $updateArray);

            $i++;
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
        $assignment_id = $result->assignment_id;
        $topic = $result->student_assignment->assignment->topic->only('id');

        $getCount = $this->courseFeaturedAssignmentMappingRepo->checkFeatureAlreadyDone(
            $topic['id']
        );
        $fetchFeaturedResult = $this->courseFeaturedAssignmentMappingRepo->getDuplicatFeatureResultId(
            $topic['id']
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

        $fetchFeaturedResult = $this->courseFeaturedAssignmentMappingRepo->getDuplicatFeatureResultId(
            $topic['id']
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

    /**
     * @param Result $result
     * @return mixed
     */
    public function sendMail(Result $result): mixed
    {
        $scores = $result
            ->resultExerciseScores()
            ->get(['serial_number', 'obtain_marks']);

        $data = [
            'studentName' => $result->student->full_name,
            'studentEmailID' => $result->student->email,
            'resultCode' => $result->assignment_id,
            'resultTopic' =>
                $result->student_assignment->assignment->topic->title,
            'enrollment_no' =>
                $result->student_assignment->enrollment->enrollment_code,
            'submitteDate' => $result->submitted_date,
            'feedbackToStudent' => $result->feedback_to_student,
            'scores' => $scores
        ];

        Mail::to($result->student->email)->queue(
            new ResultSendMail(data: $data)
        );

        $result->student->notify(new ResultEvaluated());
        auth()
            ->user()
            ?->notify(new ResultEvaluated());
        $result->update([
            'is_email_sent' => Result::EMAIL_SENT,
            'is_review_done' => Result::REVIEW_DONE,
            'status' => Result::EVALUATED,
            'mail_notification_sent_date' => date('Y-m-d', time())
        ]);

        $result->student_assignment->update([
            'status' => StudentAssignment::STATUS_EVALUATED
        ]);

        app(CourseCompletionMasterController::class)->marksheetCalculation(
            $result->student_assignment->enrollment
        );

        return apiResponse('', 'Mail Send Successfully');
    }
}

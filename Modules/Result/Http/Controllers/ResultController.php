<?php

namespace Modules\Result\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Modules\Course\Repositories\Interfaces\CourseEvaluatorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\Result\Entities\Result;
use Modules\Result\Http\Requests\StoreResultRequest;
use Modules\Result\Http\Requests\UpdateResultRequest;
use Modules\Result\Http\Resources\ResultResource;
use Modules\Result\Http\Traits\ResultTrait;
use Modules\Result\Repositories\Interfaces\CourseFeaturedAssignmentMappingRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultExerciseScoreRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;
use Throwable;
use Spatie\Activitylog\Models\Activity;


class ResultController extends Controller
{
    use ResultTrait;

    public function __construct(
        protected ResultRepositoryInterface $resultRepo,
        protected ResultExerciseScoreRepositoryInterface $resultExerciseScoreRepo,
        protected UserRepositoryInterface $userRepo,
        protected CourseRepositoryInterface $courseRepo,
        protected CourseEvaluatorMappingRepositoryInterface $courseEvaluatorMappingRepo,
        protected CourseFeaturedAssignmentMappingRepositoryInterface $courseFeaturedAssignmentMappingRepo,
        protected StudentAssignmentRepositoryInterface $studentAssignmentRepo,
        protected Excel $excel
    ) {
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        
        $rows = request('rows', 15);
        $allParams = request()->all();

        if (
            (count($allParams) === 1 && array_key_exists('rows', $allParams)) ||
            (count($allParams) === 2  && array_key_exists('rows', $allParams) && array_key_exists('cursor', $allParams))
            || (count($allParams) === 0)
        ) {
            $data = $this->resultRepo->allWithSearch(
                ['*'],
                [
                    'evaluator' => function ($query) {
                        $query->withCount([
                            'evaluator_results as pending_assignments' => function ($query) {
                                $query->where(function ($query) {
                                    $query->whereIn('status', [Result::ACTIVE, Result::RESUBMIT])
                                        ->where('evaluation_due_date', '>', now()->format('Y-m-d'));
                                });
                            },
                            'evaluator_results as backlog_assignments' => function ($query) {
                                $query->where(function ($query) {
                                    $query->whereIn('status', [Result::ACTIVE, Result::RESUBMIT])
                                        ->whereDate('evaluation_due_date', '<', now()->format('Y-m-d'));
                                });
                            }
                        ]);
                    },

                    'resultExerciseScores' => function ($query) {
                        $query->select('created_at', 'updated_at', 'result_id');
                    },

                    'student' => function ($query) {
                        $query->select(['id','full_name', 'email', 'phone']);
                    },
                    'student_assignment' => function ($query) {
                        $query->select(['id', 'submission_last_date']);
                        $query->with(
                        [
                        'assignment.topic' => function ($query) {
                            $query->select(['id', 'title']);
                        }, 
                        // 'enrollment.course.defaultEvaluator', 
                        // 'enrollment.course.defaultWritingEvaluator', 
                        'enrollment' => function ($query) {
                            $query
                                ->with(['batch' => function($query) {
                                    $query->select(['id', 'batch_date']);
                                },
                                'course' => function($query) {
                                    $query
                                    ->with(
                                        ['defaultEvaluator'
                                        , 'defaultWritingEvaluator']
                                    );
                                },
                                'edmingleBatch' => function($query) {
                                    $query->select(['id', 'edmingle_batch_name']);
                                }
                            ])
                                ->withSum(
                                    'studentAssignments as total_exercises',
                                    'number_of_exercises'
                                );
                        },
                    ]);
                    },
                    // 'student_assignment.assignment.topic',
                    // 'student_assignment.enrollment.course.defaultEvaluator',
                    // 'student_assignment.enrollment.course.defaultWritingEvaluator',
                    // 'student_assignment.enrollment' => function ($query) {
                    //     $query
                    //         ->with(['batch',
                    //         'edmingleBatch' => function($query) {
                    //             $query->select(['id', 'edmingle_batch_name']);
                    //         }
                    //         ])
                    //         ->withSum(
                    //             'studentAssignments as total_exercises',
                    //             'number_of_exercises'
                    //         );
                    // },
                ],
                $rows
            );
            return ResultResource::collection($data)->additional([
                'meta' => [
                    //'all_assignments' => $this->resultRepo->getPendinAssignmentcount(),
                    'submitted' => $this->resultRepo->allWithSearchSubmittedCount(),
                    'evaluated' => $this->resultRepo->allWithSearchEvaluatedCount(),
                    'backlog' => $this->resultRepo->allWithSearchBacklogCount(),
                    'next_page_url' => $data->nextPageUrl(),
                    'prev_page_url' => $data->previousPageUrl(),
                    'range' => [
                        'from' => $data->firstItem(),
                        'to' => $data->lastItem(),
                        'total' => $data->total()
                    ],
                    'evaluator' => auth()->user()->getRoleNames()->first() == "Evaluator" ? true : false
                ]
            ]);
        }else{
            $data = $this->resultRepo->allWithSearch(
                ['*'],
                [
                    'evaluator' => function ($query) {
                        $query->withCount([
                            'evaluator_results as pending_assignments' => function ($query) {
                                $query->where(function ($query) {
                                    $query->whereIn('status', [Result::ACTIVE, Result::RESUBMIT])
                                        ->where('evaluation_due_date', '>', now()->format('Y-m-d'));
                                });
                            },
                            'evaluator_results as backlog_assignments' => function ($query) {
                                $query->where(function ($query) {
                                    $query->whereIn('status', [Result::ACTIVE, Result::RESUBMIT])
                                        ->whereDate('evaluation_due_date', '<', now()->format('Y-m-d'));
                                });
                            }
                        ]);
                    },

                    'resultExerciseScores' => function ($query) {
                        $query->select('created_at', 'updated_at', 'result_id');
                    },

                    'student' => function ($query) {
                        $query->select(['id','full_name', 'email', 'phone']);
                    },
                    'student_assignment' => function ($query) {
                        $query->select(['id', 'submission_last_date']);
                        $query->with(
                        [
                        'assignment.topic' => function ($query) {
                            $query->select(['id', 'title']);
                        }, 
                        // 'enrollment.course.defaultEvaluator', 
                        // 'enrollment.course.defaultWritingEvaluator', 
                        'enrollment' => function ($query) {
                            $query
                                ->with(['batch' => function($query) {
                                    $query->select(['id', 'batch_date']);
                                },
                                'course' => function($query) {
                                    $query
                                    ->with(
                                        ['defaultEvaluator'
                                        , 'defaultWritingEvaluator']
                                    );
                                },
                                'edmingleBatch' => function($query) {
                                    $query->select(['id', 'edmingle_batch_name']);
                                }
                            ])
                                ->withSum(
                                    'studentAssignments as total_exercises',
                                    'number_of_exercises'
                                );
                        },
                    ]);
                    },
                    // 'student_assignment.assignment.topic',
                    // 'student_assignment.enrollment.course.defaultEvaluator',
                    // 'student_assignment.enrollment.course.defaultWritingEvaluator',
                    // 'student_assignment.enrollment' => function ($query) {
                    //     $query
                    //         ->with(['batch',
                    //         'edmingleBatch' => function($query) {
                    //             $query->select(['id', 'edmingle_batch_name']);
                    //         }
                    //         ])
                    //         ->withSum(
                    //             'studentAssignments as total_exercises',
                    //             'number_of_exercises'
                    //         );
                    // },
                ],
                $rows
            );
            return ResultResource::collection($data)->additional([
                'meta' => [
                    //'all_assignments' => $this->resultRepo->getPendinAssignmentcount(),
                    'submitted' => $this->resultRepo->allWithSearchSubmittedCount(),
                    'evaluated' => $this->resultRepo->allWithSearchEvaluatedCount(),
                    'backlog' => $this->resultRepo->allWithSearchBacklogCount(),
                    'next_page_url' => $data->nextPageUrl(),
                    'prev_page_url' => $data->previousPageUrl(),
                    'range' => [
                        'from' => $data->firstItem(),
                        'to' => $data->lastItem(),
                        'total' => $data->total()
                    ],
                    'evaluator' => auth()->user()->getRoleNames()->first() == "Evaluator" ? true : false
                ]
            ]);

        }
    }

    /**
     * @param StoreResultRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreResultRequest $request): JsonResponse
    {
        $result = $this->createResult($request);
        return apiResponse(
            [
                'result' => ResultResource::make($result->fresh())
            ],
            'Result created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateResultRequest $request
     * @param Result $result
     * @return JsonResponse
     */
    public function update(
        UpdateResultRequest $request,
        Result $result
    ): JsonResponse {
        $path = null;
        if ($request->file('feedback_file')) {
            $file = $request->file('feedback_file');

            // Generate a file name with extension
            $fileName =
                'file_' .
                auth()->user()->id .
                time() .
                '.' .
                $file->getClientOriginalExtension();

            // Save the file
            $originalFileName = $file->getClientOriginalName();

            $file->storeAs('uploads/result/feedback', $fileName, 's3');

            $path = Storage::disk('s3')->url(
                "uploads/result/feedback/{$fileName}"
            );
        }

        $this->resultRepo->update($result->id, [
            'feedback_file' => $path ?? $result->feedback_file,
            'feedback_file_original_name' => $originalFileName ?? $result->feedback_file_original_name,
            'waive_marks' => $request['waive_marks'] ? 3 : null,
            'feedback_link' => $request['feedback_link'] ?? $result->feedback_link,
        ]);

        if ($request->has('scores') && !is_null($request['scores'][0])) {
            foreach ($request['scores'] as $val) {
                $minScoreCheck = $val['obtain_marks'] < 4;
                if ($val['obtain_marks'] < 4) {
                    break;
                }
            }
            if ($minScoreCheck) {
                $this->resultRepo->update($result->id, [
                    'status' => Result::RESUBMIT,
                    'reason' => 'Obtained mark is less then acceptable mark'
                ]);

                $this->studentAssignmentRepo->update($result->assignment_id, [
                    'status' => StudentAssignment::STATUS_ACTIVE,
                    'submit_counter' =>
                        $result->student_assignment->submit_counter + 1
                ]);

                return apiResponse(
                    [],
                    'Resubmit Functionality activated!',
                    'success'
                );
            }

            foreach ($request['scores'] as $score) {
                if ($score['obtain_marks'] == 101) {
                    $this->resultExerciseScoreRepo->updateScore(
                        $result->id,
                        $score['serial_number'],
                        null
                    );
                } else {
                    $this->resultExerciseScoreRepo->updateScore(
                        $result->id,
                        $score['serial_number'],
                        $score['obtain_marks']
                    );
                }
            }
        }

         // add activity log for result update
            $userId = auth()->user()->id;
            $activity_changes = Activity::create([
                'log_name'=> 'Result  updation',
                'description' => 'Result is updated',
                'subject_type' => Result::class,
                'event' =>  'Result is updated' ,
                'subject_id' => $result->id,
                'causer_type' => null,
                'causer_id' =>  $userId,
                'properties' => null  ,
            ]);

        return apiResponse(
            [
                'result' => ResultResource::make($result->fresh())
            ],
            'Result updated successfully'
        );
    }
}

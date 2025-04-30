<?php

namespace Modules\StudentAssignment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Traits\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Excel;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Result\Entities\Result;
use Modules\Result\Repositories\Interfaces\ResultExerciseScoreRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;
use Modules\StudentAssignment\Emails\BypassLargeData;
use Modules\StudentAssignment\Emails\StudentAssignmentUpdated;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Http\Requests\BypassLargeDataSetRequest;
use Modules\StudentAssignment\Http\Requests\StoreRequest;
use Modules\StudentAssignment\Http\Requests\UpdateRequest;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentOldResource;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResource;
use Modules\StudentAssignment\Http\Traits\StudentAssignmentTrait;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;
use Throwable;

class StudentAssignmentController extends Controller
{
    use StudentAssignmentTrait;
    use ActivityLog;

    public function __construct(
        private StudentAssignmentRepositoryInterface $studentAssignmentRepo,
        private TopicRepositoryInterface $topicRepo,
        private AssignmentRepositoryInterface $assignmentRepo,
        private Excel $excel,
        private EnrollmentRepositoryInterface $enrollmentRepo,
        private TagRepositoryInterface $tagRepo,
        private ResultRepositoryInterface $resultRepo,
        private ResultExerciseScoreRepositoryInterface $resultExerciseRepo
    ) {
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = request('rows') ?? 15;

        // $total = $this->studentAssignmentRepo->allWithSearchTotalCount();
        $allParams = request()->all();
        if (
            (count($allParams) == 1 && array_key_exists('rows', $allParams)) ||
            (count($allParams) == 2  && array_key_exists('rows', $allParams) && array_key_exists('cursor', $allParams))
            || (count($allParams) === 0)
        ) {
            return StudentAssignmentOldResource::collection(
                $this->studentAssignmentRepo->allWithSearch(
                    [
                    'id',
                    'enrollment_id',
                    'assignment_id',
                    'submission_last_date',
                    'submit_counter',
                    'status',
                    'number_of_exercises',
                    'mandatory',
                    'created_by',
                    'updated_by',
                    'created_at',
                    'updated_at'
                ],
                    [
                        'enrollment' => function ($query) {
                            $query
                                ->select([
                                    'id',
                                    'batch_id',
                                    'student_id',
                                    'course_id',
                                    'enrollment_code',
                                    'type',
                                    'bootcamp_id',
                                    'bootcamp_name',
                                    'edmingle_batch_id'
                                ])
                                ->with([
                                    'batch' => function ($query) {
                                        $query->select(['id', 'batch_date']);
                                    },
                                    'student' => function ($query) {
                                        $query->select(['id', 'full_name', 'email', 'phone', 'country_id']);
                                    },
                                    'course' => function ($query) {
                                        $query->select(['id', 'course_name']);
                                    },
                                    'edmingleBatch' => function ($query) {
                                        $query->select(['id', 'edmingle_batch_name']);
                                    }
                                ])
                                ->withSum(
                                    'studentAssignments as total_exercises',
                                    'number_of_exercises'
                                );
                        },
                        'assignment' => function ($query) {
                            $query->select([
                                'id',
                                'topic_id',
                                'assignment_code',
                                'word_count',
                                'assignment_download_file',
                                'plagiarism',
                                'assignment_type',
                                'number_of_exercises'
                            ])
                                ->with([
                                    'topic' => function ($query) {
                                        $query->select(['id', 'title']);
                                    },
                                    'tags' => function ($query) {
                                        $query->with(['creator', 'updater']);
                                    }
                                ]);
                        },
                        'results' => function ($query) {
                            $query->with([
                                'student_assignment' => function ($subQuery) {
                                    $subQuery->latest();
                                },
                                'evaluator' => function ($query) {
                                    $query->select('id', 'full_name', 'email', 'phone');
                                },
                                'updater' => function ($query) {
                                    $query->select('id', 'full_name', 'email', 'phone');
                                }
                            ]);
                        },
                        'creator' => function ($query) {
                            $query->select(['id', 'first_name', 'last_name']);
                        },
                        'updater' => function ($query) {
                            $query->select(['id', 'first_name', 'last_name']);
                        }
                    ],
                    request()?->has('rows') ? request('rows') : 15
                )
            )->additional([
                'meta' => [
                    // 'total' => $total,
                    // 'submitted_assignment' => $this->studentAssignmentRepo->allWithSearchOnlySubmittedCount(),
                    // // 'submitted_evaluated_assignment' => $this->studentAssignmentRepo->allWithSearchSubmittedCount(),
                    // 'created_assignment' => $total,
                    // $this->studentAssignmentRepo->allWithSearchCreatedCount(),
                    'range' => $this->calculateRangeForCursor($rows)
                ]
            ]);
        } else {
            return StudentAssignmentResource::collection(
                $this->studentAssignmentRepo->allWithSearch(
                    ['student_assignments_view.*'],
                    [
                        'enrollment' => function ($query) {
                            $query
                                ->select([
                                    'id',
                                    // 'batch_id',
                                    // 'student_id',
                                    // 'course_id',
                                    // 'enrollment_code',
                                    'type',
                                    // 'bootcamp_id',
                                    // 'bootcamp_name',
                                    // 'edmingle_batch_id'
                                ])
                                // ->with([
                                //     'batch' => function ($query) {
                                //         $query->select(['id', 'batch_date']);
                                //     },
                                //     'student' => function ($query) {
                                //         $query->select(['id', 'full_name', 'email', 'phone', 'country_id']);
                                //     },
                                //     'course' => function ($query) {
                                //         $query->select(['id', 'course_name']);
                                //     },
                                //     'edmingleBatch' => function ($query) {
                                //         $query->select(['id','edmingle_batch_name']);
                                //     }
                                // ])
                                ->withSum(
                                    'studentAssignments as total_exercises',
                                    'number_of_exercises'
                                );
                        },
                        // 'enrollment.batch' => function ($query) {
                        //     $query->select(['id', 'batch_date']);
                        // },
                        // 'enrollment.student' => function ($query) {
                        //     $query->select(['id', 'full_name', 'email', 'phone', 'country_id']);
                        // },
                        // 'enrollment.course' => function ($query) {
                        //     $query->select(['id', 'course_name']);
                        // },
                        // 'enrollment.edmingleBatch' => function ($query) {
                        //     $query->select(['id','edmingle_batch_name']);
                        // },
                        'assignment' => function ($query) {
                            $query->select([
                                'id',
                                'topic_id',
                                'assignment_code',
                                'word_count',
                                'assignment_download_file',
                                'plagiarism',
                                'assignment_type',
                                'number_of_exercises'
                            ])
                                ->with([
                                    // 'topic' => function ($query) {
                                    //     $query->select(['id', 'title']);
                                    // },
                                    'tags' => function ($query) {
                                        $query->with(['creator', 'updater']);
                                    }
                                ]);
                        },
                        // 'assignment.topic' => function ($query) {
                        //     $query->select(['id', 'title']);
                        // },
                        // 'assignment.tags' => function ($query) {
                        //     $query->with(['creator', 'updater']);
                        // },
                        'results' => function ($query) {
                            $query->with([
                                'student_assignment' => function ($subQuery) {
                                    $subQuery->latest();
                                },
                                'evaluator' => function ($query) {
                                    $query->select('id', 'full_name', 'email', 'phone');
                                },
                                'updater' => function ($query) {
                                    $query->select('id', 'full_name', 'email', 'phone');
                                }
                            ]);
                        },
                        'creator' => function ($query) {
                            $query->select(['id', 'first_name', 'last_name']);
                        },
                        'updater' => function ($query) {
                            $query->select(['id', 'first_name', 'last_name']);
                        }
                    ],
                    request()?->has('rows') ? request('rows') : 15
                )
            )->additional([
                'meta' => [
                    // 'total' => $total,
                    // 'submitted_assignment' => $this->studentAssignmentRepo->allWithSearchOnlySubmittedCount(),
                    // // 'submitted_evaluated_assignment' => $this->studentAssignmentRepo->allWithSearchSubmittedCount(),
                    // 'created_assignment' => $total,
                    // $this->studentAssignmentRepo->allWithSearchCreatedCount(),
                    'range' => $this->calculateRangeForCursor($rows)
                ]
            ]);
        }
    }


    /**
     * @param request $request
     * @return jsonResponse
     */

     public function getMetaData() : JsonResponse
     {
         return apiResponse([
             'data' => [
                 'total' => $total = $this->studentAssignmentRepo->allWithSearchTotalCount(),
                 'submitted_assignment' => $this->studentAssignmentRepo->allWithSearchOnlySubmittedCount(),
             ],
             
         ]);
     }

    /**
     * @param StoreRequest $request
     * @return mixed
     * @throws Throwable
     */
    public function store(StoreRequest $request): mixed
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        // If we found a topic then
        if (
            $topic = $this->topicRepo->find(
                'title',
                $request['assignment_topic']
            )
        ) {
            try {
                $studentAssignment = DB::transaction(function () use (
                    $topic,
                    $request
                ) {
                    foreach ($request['enrollment_ids'] as $id) {
                        $enrollment = Enrollment::query()
                            ->where(function ($query) use ($id) {
                                $query->where('id', $id)->whereRelation('course', 'course_category_id', 8)->orwhereNotNull('batch_id');
                            })
                            ->where('id', $id)
                            ->first();
                        if ($enrollment) {
                            /** checking If same topic assignment Already exists for specific enrollment */

                            $checkEnrollmentTopic = $this->studentAssignmentRepo->checkEnrollmentTopic(
                                $enrollment->id,
                                $topic->id
                            );
                            $assignmentLog = new AssignmentLog();
                            $assignmentLog->process_id = time();
                            $assignmentLog->assignment_type = 'N';
                            $assignmentLog->server_request = json_encode($_SERVER);
                            $assignmentLog->created_by = auth()->user()->id;
                            $assignmentLog->created_at = date('Y-m-d H:i:s');
                            $assignmentLog->save();
                            if ($checkEnrollmentTopic) {

                                $assignmentLogMapping = new AssignmentLogMapping();
                                $assignmentLogMapping->assignment_log_id =
                                    $assignmentLog->id;
                                $assignmentLogMapping->enrollment_id = $id;
                                $assignmentLogMapping->student_name =
                                    $enrollment->student->full_name;
                                $assignmentLogMapping->student_email =
                                    $enrollment->student->email;
                                $assignmentLogMapping->student_id =
                                    $enrollment->student_id;
                                $assignmentLogMapping->sent_status =
                                    AssignmentLog::NOT_SENT;
                                $assignmentLogMapping->created_at = date(
                                    'Y-m-d H:i:s'
                                );
                                $assignmentLogMapping->save();
                                throw new \Exception('This Enrollment Already Has This Topic, Please try with another topic');
                            }

                            // create assignment
                            $assignment = $this->createAssignment(
                                $request,
                                $topic->id,
                                $enrollment
                            );
                           
                            // $this->triggerStudentAssignmentEvent($assignment,$enrollment,'Assignment.Create.AP');
                            // Attach Tags to Assignment
                            $this->attachTags($request, $assignment);

                            // create student assignment
                            $student_assignment = $this->createStudentAssignment(
                                $request,
                                $id,
                                $assignment->id
                            );
                            $this->triggerStudentAssignmentEvent($assignment,$enrollment,'Assignment.Create.AP');
                            $assignmentLogMapping = new AssignmentLogMapping();
                            $assignmentLogMapping->assignment_log_id =
                                $assignmentLog->id;
                            $assignmentLogMapping->enrollment_id = $id;
                            $assignmentLogMapping->assignment_id = $assignment->id;
                            $assignmentLogMapping->student_name =
                                $enrollment->student->full_name;
                            $assignmentLogMapping->student_email =
                                $enrollment->student->email;
                            $assignmentLogMapping->student_id =
                                $enrollment->student_id;
                            $assignmentLogMapping->assignment_code =
                                $assignment->assignment_code;
                            $assignmentLogMapping->assignment_type =
                                $assignment->assignment_type;
                            $assignmentLogMapping->sent_status =
                                AssignmentLog::SENT;
                            $assignmentLogMapping->created_at = now();
                            $assignmentLogMapping->save();

                            // FIRST_ASSIGNMENT_SENDING_LOG
                            $check_if_enrollment_exist = StudentAssignment::query()
                                ->whereRelation(
                                    'assignment',
                                    'assignment_type',
                                    Assignment::TYPE_SUBJECTIVE
                                )
                                ->where('enrollment_id', $id)
                                ->get();
                            // CHECK IF THE ASSIGNMENT TYPE IS SUBJECTIVE FOR FIRST_ASSIGNMENT_SENDING_LOG
                            if (
                                $request['assignment_type'] ==
                                Assignment::TYPE_SUBJECTIVE
                            ) {
                                if (count($check_if_enrollment_exist) == 1) {
                                    $course_batch = Enrollment::where(
                                        'id',
                                        $id
                                    )->first();
                                    $fasl = new FirstAssignmentSendLog();
                                    $fasl->enrollment_id = $id;
                                    $fasl->assignment_id = $student_assignment->id;
                                    $fasl->course_id = $course_batch->course_id;
                                    $fasl->batch_id = $course_batch->batch_id;
                                    $fasl->first_assignment_send_at = date(
                                        'Y-m-d',
                                        strtotime($student_assignment->created_at)
                                    );
                                    $fasl->status =
                                        FirstAssignmentSendLog::status_1;
                                    $fasl->save();
                                }
                            }
                        }
                    }
                    
                });

                
                return apiResponse(
                    [],
                    'Student Assignments created successfully',
                    statusCode: 201
                );
            } catch (\Exception $e) {
                // Catch the exception and return the error response
                return apiResponse([], $e->getMessage(), 'error', 422);
            }
        }

        // If we didn't find a topic then
        $studentAssignment = DB::transaction(function () use ($request) {
            $topic = $this->topicRepo->create([
                'title' => $request['assignment_topic'],
                'created_by' => $request['created_by']
            ]);
            foreach ($request['enrollment_ids'] as $id) {
                $enrollment = Enrollment::query()
                    ->whereRelation('course', 'course_category_id', 8)
                    ->orwhereNotNull('batch_id')
                    ->where('id', $id)
                    ->first();

                if ($enrollment) {
                    $enrollment = $this->enrollmentRepo->find('id', $id);

                    $assignmentLog = new AssignmentLog();
                    $assignmentLog->process_id = time();
                    $assignmentLog->assignment_type = 'N';
                    $assignmentLog->server_request = json_encode($_SERVER);
                    $assignmentLog->created_by = auth()->user()->id;
                    $assignmentLog->created_at = date('Y-m-d H:i:s');
                    $assignmentLog->save();

                    // create assignment
                    $assignment = $this->createAssignment(
                        $request,
                        $topic->id,
                        $enrollment
                    );
                    // $this->triggerStudentAssignmentEvent($assignment,$enrollment,'Assignment.Create.AP');
                    // Attach Tags to Assignment
                    $this->attachTags($request, $assignment);

                    // create student assignment

                    $student_assignment = $this->createStudentAssignment(
                        $request,
                        $id,
                        $assignment->id
                    );
                    $this->triggerStudentAssignmentEvent($assignment,$enrollment,'Assignment.Create.AP');
                    $assignmentLogMapping = new AssignmentLogMapping();
                    $assignmentLogMapping->assignment_log_id =
                        $assignmentLog->id;
                    $assignmentLogMapping->enrollment_id = $id;
                    $assignmentLogMapping->assignment_id = $assignment->id;
                    $assignmentLogMapping->student_name =
                        $enrollment->student->full_name;
                    $assignmentLogMapping->student_email =
                        $enrollment->student->email;
                    $assignmentLogMapping->student_id = $enrollment->student_id;
                    $assignmentLogMapping->assignment_code =
                        $assignment->assignment_code;
                    $assignmentLogMapping->assignment_type =
                        $assignment->assignment_type;
                    $assignmentLogMapping->sent_status = AssignmentLog::SENT;
                    $assignmentLogMapping->created_at = date('Y-m-d H:i:s');
                    $assignmentLogMapping->save();

                    // FIRST_ASSIGNMENT_SENDING_LOG
                    $check_if_enrollment_exist = StudentAssignment::query()
                        ->whereRelation(
                            'assignment',
                            'assignment_type',
                            Assignment::TYPE_SUBJECTIVE
                        )
                        ->where('enrollment_id', $id)
                        ->get();
                    // CHECK IF THE ASSIGNMENT TYPE IS SUBJECTIVE FOR FIRST_ASSIGNMENT_SENDING_LOG
                    if (
                        $request['assignment_type'] ==
                        Assignment::TYPE_SUBJECTIVE
                    ) {
                        if (count($check_if_enrollment_exist) == 1) {
                            $course_batch = Enrollment::where(
                                'id',
                                $id
                            )->first();
                            $fasl = new FirstAssignmentSendLog();
                            $fasl->enrollment_id = $id;
                            $fasl->assignment_id = $student_assignment->id;
                            $fasl->course_id = $course_batch->course_id;
                            $fasl->batch_id = $course_batch->batch_id;
                            $fasl->first_assignment_send_at = date(
                                'Y-m-d',
                                strtotime($student_assignment->created_at)
                            );
                            $fasl->status = FirstAssignmentSendLog::status_1;
                            $fasl->save();
                        }
                    }
                }
            }
        });
        return apiResponse(
            [],
            'Student Assignments created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateRequest $request
     * @param StudentAssignment $studentAssignment
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(
        UpdateRequest $request,
        StudentAssignment $studentAssignment
    ): JsonResponse {
        $request->request->add(['updated_by' => auth()->user()->id]);
        // $topic = $this->topicRepo->findById(
        //     $studentAssignment->assignment->topic_id
        // );
        if (
            $topic = $this->topicRepo->find(
                'title',
                $request['assignment_topic']
            )
        ) {
            $topic = $topic;
        } else {
            $topic = $this->topicRepo->create([
                'title' => $request['assignment_topic'],
                'created_by' => $request['updated_by']
            ]);
        }
        $topic_id = $request->request->add(['topic_id' => $topic->id]);
        DB::transaction(function () use ($studentAssignment, $topic, $request) {
            $this->topicRepo->update(
                $topic->id,
                $request->only(['title', 'updated_by'])
            );
            $studentAssignment->update(
                $request->only([
                    'submission_last_date',
                    'number_of_exercises',
                    'updated_by'
                ])
            );
            $this->assignmentRepo->update(
                $studentAssignment->assignment_id,
                $request->only([
                    'topic_id',
                    'assignment_download_file',
                    'assignment_type',
                    'plagiarism',
                    'number_of_exercises',
                    'word_count',
                    'updated_by'
                ])
            );
            $this->syncTags($request, $studentAssignment->assignment);
            $this->triggerUpdateAssignmentEvent($studentAssignment,'Assignment.Updated.AP');
            // Send the Mail to Student
            Mail::to($studentAssignment->enrollment->student->email)->queue(
                new StudentAssignmentUpdated($studentAssignment, $studentAssignment->enrollment->student->full_name, $studentAssignment->enrollment->course->course_name, $studentAssignment->assignment->topic->title)
            );
        });
        return apiResponse(
            [
                'student_assignment' => StudentAssignmentResource::make(
                    $studentAssignment->fresh()
                )
            ],
            'Student Assignment updated successfully'
        );
    }

    /**
     * @param StudentAssignment $studentAssignment
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy(StudentAssignment $studentAssignment): JsonResponse
    {
        if (
            $studentAssignment->status === StudentAssignment::STATUS_SUBMITTED
        ) {
            return apiResponse(
                [],
                'Student Assignment with status Submitted cannot be deleted',
                'error',
                404
            );
        }

        // this function will delete or replace enrty in first assignment send log table for NPS
        $this->deleteFirstAssignmentLog($studentAssignment);

        // save activity log
        $user = auth()->user();
        activity()
            ->on($studentAssignment)
            ->by($user)
            ->withProperties([
                'student_assignment_id' => $studentAssignment->id,
                'assignment_id' => $studentAssignment->assignment_id
            ])
            ->event('Student Assignment Deleted')
            ->log('Student Assignment Deleted');

        $studentAssignment->delete();
        $this->triggerDeleteAssignmentEvent($studentAssignment,'Assignment.Deleted.AP');
        $this->deleteCorespondingResults($studentAssignment->id);
        return apiResponse([], 'Student Assignment deleted successfully');
    }

    public function bypass_large_csv_set(BypassLargeDataSetRequest $request)
    {
        $data = [
            'user_name' => auth()->user()->full_name,
            'email' => auth()->user()->email,
            'component' => $request->component,
            'comment' => $request->comment,
            'subject2' => 'Large CSV Export Request'
        ];
        $admin_user = ['sultanul@lawsikho.in', 'dipanajan@lawsikho.in'];
        $admin = ['sudeep@ipleaders.in', 'sudeep@lawsikho.in'];
        Mail::to($admin_user)
            ->send(new BypassLargeData(data: $data));

        return [
            'data' => 'CSV Export Request Send to the Admin',
            'message' => 'CSV Export Request Send to the Admin',
            'status' => 'success'
        ];
    }

}

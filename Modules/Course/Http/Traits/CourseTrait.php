<?php

namespace Modules\Course\Http\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\MockQuestion;
use Modules\Course\Http\Requests\TransferEnrollmentToNewCourseRequest;
use Modules\Course\Http\Resources\CourseBatchesResource;
use Modules\Course\Http\Resources\courseIndexForAssignmentLibraryResource;
use Modules\Course\Http\Resources\CourseMentorsMappingResource;
use Modules\Course\Http\Resources\SearchCourseResource;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Http\Controllers\CourseCategoryController;
use Modules\CourseFaq\Http\Resources\CourseFaqResource;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Throwable;

trait CourseTrait
{
    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        return SearchCourseResource::collection(
            $this->courseRepo->searchCourses()
        )->additional([
            'meta' => ['total' => $this->courseRepo->searchCoursesCount()]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->courseRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->courseRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->courseRepo->allWithSearchCountWithPreviousPageCursor(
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
     * @param $id
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function courseFaqs($id)
    {
        if (!($course = $this->courseRepo->findById($id))) {
            return apiResponse([], 'Course Not Found', 'error', 404);
        }

        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return CourseFaqResource::collection(
            $course
                ->faqs()
                ->latest('id')
                ->cursorPaginate(1)
        )->additional([
            'meta' => [
                'total' => 2,
                'range' => $this->calculateRangeForCourseFaqCursor(
                    $rows,
                    $course
                )
            ]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCourseFaqCursor(
        $rows,
        Course $course
    ): mixed {
        $totalRecordsCount = $course->faqs()->count();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $course
                    ->faqs()
                    ->latest('id')
                    ->where('id', '>=', $cursor->id)
                    ->count();
                // $totalBeforeCursor = $this->courseRepo->allWithSearchCountWithNextPageCursor(
                //     $cursor->id,
                //     ['*']
                // );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $course
                ->faqs()
                ->where('id', '<=', $cursor->id)
                ->count();
            // $totalAfterCursor = $this->courseRepo->allWithSearchCountWithPreviousPageCursor(
            //     $cursor->id,
            //     ['*']
            // );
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

    public function transferToOther(
        TransferEnrollmentToNewCourseRequest $request
    ): JsonResponse {
        // If the course is related to Enrollments then we will transfer it
        if (
            $this->courseRepo
            ->findById($request->current_id)
            ?->enrollments->count() > 0
        ) {
            $this->enrollmentRepo->updateTheCourseIdToNewId(
                $request->current_id,
                $request->new_id
            );

            return apiResponse([], 'Enrollments updated with new course id');
        }

        return apiResponse([], 'Nothing to update');
    }

    /**
     * @return JsonResponse
     */
    public function searchCoursesWithArray(): JsonResponse
    {
        return apiResponse($this->courseRepo->searchCoursesWithArray());
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function courseIndexForAssignmentLibrary(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return courseIndexForAssignmentLibraryResource::collection(
            $this->courseRepo->coursesWithAssignmentCount($rows)
        )->additional([
            'meta' => [
                'total' => $this->courseRepo->coursesWithAssignmentCountTotal(),
                'range' => $this->calculateRangeForCursorForCourseIndexForAssignmentLibrary(
                    $rows
                )
            ]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursorForCourseIndexForAssignmentLibrary(
        $rows
    ): array {
        $totalRecordsCount = $this->courseRepo->allWithSearchWithOutPaginationCountForCourseIndexForAssignmentLibrary();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->courseRepo->allWithSearchCountWithNextPageCursorForCourseIndexForAssignmentLibrary(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->courseRepo->allWithSearchCountWithPreviousPageCursorForCourseIndexForAssignmentLibrary(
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
     * @throws Throwable
     */
    public function createCourse($request)
    {
        if (auth()->user()) {
            $request->request->add(['created_by' => auth()->user()->id]);
        } else {
            $request->request->add(['created_by' => null]);
        }

        return DB::transaction(function () use ($request) {
            $course = $this->courseRepo->create(
                $request->only([
                    'status',
                    'course_name',
                    'course_category_id',
                    'duration_days',
                    'default_evaluator_id',
                    'default_written_evaluator_id',
                    'student_coach_id',
                    'student_writing_coach_id',
                    'freelance_id',
                    'placement_id',
                    'created_by',
                    'course_type'
                ])
            );
            if ($request->has('evaluators')) {
                foreach ($request->evaluators as $evaluator) {
                    $this->courseEvaluatorMappingRepo->create([
                        'course_id' => $course->id,
                        'evaluator_id' => $evaluator
                    ]);
                }
            }
            if ($request->has('mentors')) {
                foreach ($request->mentors as $mentor) {
                    $this->courseMentorMappingRepo->create([
                        'course_id' => $course->id,
                        'mentor_id' => $mentor
                    ]);
                }
            }

            return $course;
        });
    }

    /**
     * @param $request
     * @param Course $course
     * @return void
     * @throws Throwable
     */
    public function updateCourse($request, Course $course): void
    {
        if (auth()->user()) {
            $request->request->add(['updated_by' => auth()->user()->id]);
        } else {
            $request->request->add(['updated_by' => null]);
        }
        DB::transaction(function () use ($course, $request) {
            $course->update(
                $request->only(
                    'status',
                    'course_name',
                    'course_category_id',
                    'duration_days',
                    'default_evaluator_id',
                    'default_written_evaluator_id',
                    'student_coach_id',
                    'student_writing_coach_id',
                    'freelance_id',
                    'placement_id',
                    'updated_by'
                )
            );
            if (
                $request->has('evaluators') &&
                $request->has('remove_evaluators') === false
            ) {
                $this->courseEvaluatorMappingRepo->deleteAllRecordsWithSpecificCourseID(
                    $course->id
                );
                foreach ($request->evaluators as $evaluator) {
                    $this->courseEvaluatorMappingRepo->create([
                        'course_id' => $course->id,
                        'evaluator_id' => $evaluator
                    ]);
                }
            }
            if ($request->has('remove_evaluators')) {
                $this->courseEvaluatorMappingRepo->deleteAllRecordsWithSpecificCourseID(
                    $course->id
                );
            }
            if (
                $request->has('mentors') &&
                $request->has('remove_mentors') === false
            ) {
                $this->courseMentorMappingRepo->deleteAllRecordsWithSpecificCourseID(
                    $course->id
                );
                foreach ($request->mentors as $mentor) {
                    $this->courseMentorMappingRepo->create([
                        'course_id' => $course->id,
                        'mentor_id' => $mentor
                    ]);
                }
            }
            if ($request->has('remove_mentors')) {
                $this->courseMentorMappingRepo->deleteAllRecordsWithSpecificCourseID(
                    $course->id
                );
            }
        });
    }

    /**
     * @param Course $course
     * @return JsonResponse
     */
    public function courseMentors(Course $course): JsonResponse
    {
        return apiResponse([
            'mentors' => CourseMentorsMappingResource::collection(
                $course->mentors
            )
        ]);
    }

    public function courseStudentAssignmentsDashboardData(): JsonResponse
    {
        return Cache::remember(
            'dashboard.course_assignment.data',
            60 * 30,
            function () {
                return apiResponse([
                    'pie' => [
                        ['Section', 'Number'],
                        [
                            'Pending',
                            $this->studentAssignmentRepo->totalStudentAssignmentsWhereStatusIsPending()
                        ],
                        [
                            'Submitted',
                            $this->studentAssignmentRepo->totalStudentAssignmentsWhereStatusIsSubmittedAndEvaluated()
                        ]
                    ],
                    'courses' => $this->courseRepo->topCoursesWithAssignmentPending()
                ]);
            }
        );
    }

    /**
     * @param Course $course
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function batchesPerformance(
        Course $course
    ): JsonResponse|AnonymousResourceCollection {
        $batchIds = $course
            ->enrollments()
            ->pluck('batch_id')
            ->unique();

        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $total = $this->batchesPerformanceGetCount($batchIds, $course->id);

        return CourseBatchesResource::collection(
            $this->batchesPerformanceGetValue($batchIds, $rows, $course->id)
        )->additional([
            'meta' => [
                'total' => $total,
                'range' => $this->calculateRangeForCursorForBatchesPerformance(
                    $rows,
                    $batchIds,
                    $course->id
                )
            ]
        ]);
    }

    /**
     * @param $batchIds
     * @param $courseID
     * @return int
     */
    private function batchesPerformanceGetCount($batchIds, $courseID): int
    {
        return $this->batchesPerformanceGeneralQuery(
            $batchIds,
            $courseID
        )->count();
    }

    private function batchesPerformanceGeneralQuery($batchIds, $courseId)
    {
        return CourseBatch::query()
            ->select(['id', 'batch_date'])
            ->whereIn('id', $batchIds)
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(
                    'batch_date',
                    'LIKE',
                    '%' . request('search') . '%'
                )
            )
            ->with([
                'enrollments' => function ($query) use ($courseId) {
                    $query
                        ->where('course_id', '=', $courseId)
                        ->select(['course_id', 'batch_id'])
                        ->withCount([
                            'studentAssignments',
                            'studentAssignments as submitted_assignments_count' => function (
                                $query
                            ) {
                                $query
                                    ->where(
                                        'student_assignments.status',
                                        '=',
                                        StudentAssignment::STATUS_SUBMITTED
                                    )
                                    ->orWhere(
                                        'student_assignments.status',
                                        '=',
                                        StudentAssignment::STATUS_EVALUATED
                                    );
                            },
                            'studentAssignments as un_submitted_assignments_count' => function (
                                $query
                            ) {
                                $query->where(
                                    'student_assignments.status',
                                    '=',
                                    StudentAssignment::STATUS_ACTIVE
                                );
                            }
                        ]);
                }
            ])
            ->withCount([
                'enrollments' => function ($query) use ($courseId) {
                    $query->where('course_id', '=', $courseId);
                },
                'student_assignments' => function ($query) use ($courseId) {
                    $query->whereRelation(
                        'enrollment',
                        'course_id',
                        '=',
                        $courseId
                    );
                },
                'student_assignments as submitted_student_assignments' => function (
                    $query
                ) use ($courseId) {
                    $query
                        ->whereRelation(
                            'enrollment',
                            'course_id',
                            '=',
                            $courseId
                        )
                        ->whereIn('student_assignments.status', [
                            StudentAssignment::STATUS_SUBMITTED,
                            StudentAssignment::STATUS_EVALUATED
                        ]);
                },
                'enrollments as number_of_students_submitted_assignments' => function (
                    Builder $query
                ) use ($courseId) {
                    $query
                        ->where('course_id', '=', $courseId)
                        ->whereHas('studentAssignments', function ($query) {
                            $query->whereIn('status', [
                                StudentAssignment::STATUS_SUBMITTED,
                                StudentAssignment::STATUS_EVALUATED
                            ]);
                        });
                },
                'enrollments as number_of_students_who_have_student_assignments' => function (
                    $query
                ) use ($courseId) {
                    $query
                        ->where('course_id', '=', $courseId)
                        ->whereHas('studentAssignments');
                }
            ])
            ->latest('id');
    }

    private function batchesPerformanceGetValue($batchIds, $rows, $courseId)
    {
        return $this->batchesPerformanceGeneralQuery(
            $batchIds,
            $courseId
        )->cursorPaginate($rows);
    }

    private function calculateRangeForCursorForBatchesPerformance(
        $rows,
        $batchIds,
        $courseId
    ) {
        $totalRecordsCount = $this->allWithSearchWithOutPaginationCountBatchesPerformance(
            $batchIds,
            $courseId
        );
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->allWithSearchCountWithNextPageCursorBatchesPerformance(
                    $cursor->id,
                    $batchIds,
                    $courseId
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->allWithSearchCountWithPreviousPageCursorBatchesPerformance(
                $cursor->id,
                $batchIds,
                $courseId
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

    private function allWithSearchWithOutPaginationCountBatchesPerformance(
        $batchIds,
        $courseId
    ) {
        return $this->batchesPerformanceGeneralQuery(
            $batchIds,
            $courseId
        )->count();
    }

    private function allWithSearchCountWithNextPageCursorBatchesPerformance(
        $id,
        $batchIds,
        $courseId
    ) {
        return $this->batchesPerformanceGeneralQuery($batchIds, $courseId)
            ->where('id', '>=', $id)
            ->count();
    }

    private function allWithSearchCountWithPreviousPageCursorBatchesPerformance(
        $id,
        $batchIds,
        $courseId
    ) {
        return $this->batchesPerformanceGeneralQuery($batchIds, $courseId)
            ->where('id', '<=', $id)
            ->count();
    }

    /**
     * @param Course $course
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function batchesPerformanceTotal(
        Course $course
    ): JsonResponse|AnonymousResourceCollection {
        $batchIds = $course
            ->enrollments()
            ->pluck('batch_id')
            ->unique();

        $batches = $this->batchesPerformanceGeneralQuery(
            $batchIds,
            $course->id
        )->get();

        return apiResponse([
            'total_number_of_students' => $batches->sum('enrollments_count'),
            'submitted_assignments_percentage' => calculateThePercentage(
                $batches->sum('student_assignments_count'),
                $batches->sum('submitted_student_assignments')
            ),
            'total_number_of_students_who_submitted_the_assignments' => $batches->sum(
                'number_of_students_submitted_assignments'
            ),
            'total_number_of_students_who_submitted_the_assignments_percentage' => calculateThePercentage(
                $batches->sum('enrollments_count'),
                $batches->sum('number_of_students_submitted_assignments')
            ),
            'total_number_of_students_where_submitted_assignments_is_40_or_above' => app(
                CourseCategoryController::class
            )->calculateTotalStudentsWhoSubmittedAssignmentsPercentageIs40OrAbove(
                $batches
            ),
            'total_percentage_of_students_where_submitted_assignments_is_40_or_above' => calculateThePercentage(
                $batches->sum('enrollments_count'),
                app(
                    CourseCategoryController::class
                )->calculateTotalStudentsWhoSubmittedAssignmentsPercentageIs40OrAbove(
                    $batches
                )
            ),
            'total_number_of_students_submitted_assignments_is_zero' => app(
                CourseCategoryController::class
            )->calculateTotalStudentsWhoSubmittedAssignmentsIsZero($batches),
            'total_percentage_of_students_submitted_assignments_is_zero' => calculateThePercentage(
                $batches->sum('enrollments_count'),
                app(
                    CourseCategoryController::class
                )->calculateTotalStudentsWhoSubmittedAssignmentsIsZero($batches)
            )
        ]);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function courses_except_bootcamp(Request $request): JsonResponse
    {
        $request->validate(
            [
                'bootcamp_id' => ['required'],
                'student_id' => ['required', 'exists:students,id']
            ],
            [
                'bootcamp_id.required' => 'Bootcamp ID is Required'
            ]
        );

        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;

        $course_ids = Enrollment::query()
            ->where('bootcamp_id', request('bootcamp_id'))
            ->where('student_id', request('student_id'))
            ->groupBy('course_id')
            ->select('course_id')
            ->get()
            ->pluck('course_id')
            ->toArray();

        $query = Course::query()
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query->where(
                        'course_name',
                        'LIKE',
                        '%' . request('search') . '%'
                    );
                })
            )
            ->select(['id', 'course_name'])
            ->whereNotIn('id', $course_ids)
            ->offset($offset)
            ->limit($limit)
            ->get();

        return response()->json(
            [
                'data' => $query,
                'meta' => [
                    'total' => $query->count()
                ]
            ],
            200
        );
    }

    // public function addQuestion($request)
    // {
    //     $request->validate([
    //         'course_id' => 'exists:courses,id',
    //         'question' => 'array',
    //         'is_mandatory' => 'boolean',
    //         'status' => 'boolean',
    //     ]);
    //     $courseId = $request->course_id;
    //     $isMandatory = $request->is_mandatory ?? 1;
    //     $status = $request->status ?? 1;

    //     $questions = $request->input('question');
    //     MockQuestion::where('course_id', $courseId)
    //             ->where('status', 1)
    //             ->update(['status' => 0]);
    //     $savedQuestions = [];

    //     foreach ($questions as $questionData) {
    //         $data = [
    //             'course_id' => $courseId,
    //             'question' => $questionData,
    //             'is_mandatory' => $isMandatory,
    //             'status' => $status,
    //             'updated_by' => auth()->id(),
    //         ];
    //         $mockQuestion = MockQuestion::create($data);
    //         $savedQuestions[] = $mockQuestion;
    //     }
    //     return response()->json($savedQuestions);
    // }

    //     public function addOrUpdateQuestions(Request $request)
    //     {

    //     $request->validate([
    //         'course_id' => 'required|exists:courses,id',
    //         'questions' => 'required|array',
    //         'questions.*' => 'required|string',
    //         'is_mandatory' => 'boolean',
    //         'status' => 'boolean',
    //     ]);

    //     $courseId = $request->course_id;
    //     $isMandatory = $request->is_mandatory ?? 1;
    //     $status = $request->status ?? 1;
    //     $questions = $request->input('questions');


    //     $existingQuestions = MockQuestion::where('course_id', $courseId)->get();
    //     $existingQuestionsMap = $existingQuestions->keyBy('question');
    //     $processedQuestions = [];

    //     foreach ($questions as $questionText) {
    //         $data = [
    //             'course_id' => $courseId,
    //             'question' => $questionText,
    //             'is_mandatory' => $isMandatory,
    //             'status' => $status,
    //             'updated_by' => auth()->id(),
    //         ];

    //         if (isset($existingQuestionsMap[$questionText])) {

    //             $mockQuestion = $existingQuestionsMap[$questionText];
    //             $mockQuestion->update($data);
    //             $processedQuestions[] = $mockQuestion->id;
    //         } else {

    //             MockQuestion::where('course_id', $courseId)->update(['status' => 0]);


    //             $data['created_by'] = auth()->id();
    //             $mockQuestion = MockQuestion::create($data);
    //             $processedQuestions[] = $mockQuestion->id;
    //         }
    //     }


    //     return response()->json($processedQuestions);
    // }
    public function addOrUpdateQuestions(Request $request)
    {
        // Validate the request data
        $request->validate([
            'course_id' => 'required|exists:courses,id',
            'questions' => 'required|array',
            'questions.*' => 'required|string',

        ]);

        $courseId = $request->course_id;
        $status = $request->status ?? 1;
        $questions = $request->input('questions');
        $savedQuestions = [];

        MockQuestion::where(['course_id' => $courseId, 'status' => 1])->update([
            'status' => 0,
            'updated_by' => auth()->id(),
        ]);

        foreach ($questions as $questionText) {
            $data = [
                'course_id' => $courseId,
                'question' => $questionText,
                'is_mandatory' => 1,
                'status' => 1,
                'created_by' => auth()->id(),
                'created_at' => now(),
            ];

            $newQuestion = MockQuestion::create($data);
            $savedQuestions[] = $newQuestion;
        }


        return response()->json(['status' => 'success'], 200);
    }
    public function getQuestion($courseId)
    {

        $query = MockQuestion::where('status', 1)
            ->select('question', 'course_id');

        // If a specific course ID is provided, add the filter
        if ($courseId) {
            $query->where('course_id', $courseId);
        }

        // Fetch and group questions by course_id
        $questions = $query->get()->groupBy('course_id');

        // Prepare the response data
        $response = [];
        foreach ($questions as $courseId => $courseQuestions) {
            $response = $courseQuestions->pluck('question');
        }

        // Return the JSON response
        return $this->apiResponse(
            ['question' => $response],
            'question fetched successfully',
            statusCode: 201
        );
    }
}

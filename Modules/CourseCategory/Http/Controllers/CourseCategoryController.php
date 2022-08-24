<?php

namespace Modules\CourseCategory\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Course\Entities\Course;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCategory\Http\Requests\Store;
use Modules\CourseCategory\Http\Requests\TransferToNewCategoryRequest;
use Modules\CourseCategory\Http\Requests\UpdateRequest;
use Modules\CourseCategory\Http\Resources\CategoriesCoursesResource;
use Modules\CourseCategory\Http\Resources\CourseCategoriesForPackageCreationResource;
use Modules\CourseCategory\Http\Resources\CourseCategoryResponse;
use Modules\CourseCategory\Http\Resources\SearchCategoryResource;
use Modules\CourseCategory\Repositories\Interfaces\CourseCategoryRepositoryInterface;
use Modules\CourseCategoryCriteria\Repositories\Interfaces\CourseCategoryCriteriaRepositoryInterface;
use Modules\StudentAssignment\Entities\StudentAssignment;

class CourseCategoryController extends Controller
{
    public function __construct(
        private CourseCategoryRepositoryInterface $courseCategoryRepo,
        private CourseCategoryCriteriaRepositoryInterface $courseCategoryCriteriaRepo,
        private CourseRepositoryInterface $courseRepo
    ) {
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return CourseCategoryResponse::collection(
            $this->courseCategoryRepo->allWithSearch(['*'], ['courses'], $rows)
        )->additional([
            'meta' => [
                'total' => $this->courseCategoryRepo->total_course_category(),
                'total_course_category' => $this->courseCategoryRepo->total_course_category(),
                'total_active_course_category' => $this->courseCategoryRepo->total_active_course_category(),
                'total_deactive_course_category' => $this->courseCategoryRepo->total_deactive_course_category(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param Store $request
     * @return JsonResponse
     */
    public function store(Store $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $courseCategory = $this->courseCategoryRepo->create(
            $request->only([
                'category_name',
                'status',
                'parent_id',
                'created_by'
            ])
        );
        if (
            $request->hasAny([
                'minimum_exercises',
                'each_exercises_marks',
                'pass_marks_needed_percent',
                'pass_marks_needed',
                'total_marks'
            ])
        ) {
            $request->request->add(['category_id' => $courseCategory->id]);
            $this->courseCategoryCriteriaRepo->create(
                $request->except([
                    'category_name',
                    'status',
                    'parent_id',
                    'created_by'
                ])
            );
        }

        return $this->apiResponse(
            [
                'course_category' => CourseCategoryResponse::make(
                    $this->courseCategoryRepo->findById($courseCategory->id)
                )
            ],
            'Course Category created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function update(UpdateRequest $request, $id): JsonResponse
    {
        if (!($courseCategory = $this->courseCategoryRepo->findById($id))) {
            return $this->apiResponse(
                [],
                'Course Category Not Found',
                'error',
                404
            );
        }

        $request->request->add(['updated_by' => auth()->user()->id]);

        $this->courseCategoryRepo->update(
            $id,
            $request->only([
                'category_name',
                'status',
                'parent_id',
                'updated_by'
            ])
        );
        if ($request['add_or_not'] == 1) {
            if ($courseCategory->criteria) {
                $this->courseCategoryCriteriaRepo->update(
                    $courseCategory->criteria->id,
                    $request->except([
                        'category_name',
                        'status',
                        'add_or_not',
                        'course_category_id',
                        'parent_id',
                        'updated_by'
                    ])
                );
            } else {
                $request->request->add(['category_id' => $courseCategory->id]);
                $this->courseCategoryCriteriaRepo->create(
                    $request->except([
                        'category_name',
                        'status',
                        'add_or_not',
                        'course_category_id',
                        'parent_id',
                        'updated_by'
                    ])
                );
            }
        } elseif ($request['add_or_not'] == 0 && $courseCategory->criteria) {
            $this->courseCategoryCriteriaRepo->delete(
                $courseCategory->criteria->id
            );
        }

        return $this->apiResponse(
            [
                'course_category' => CourseCategoryResponse::make(
                    $courseCategory->fresh()
                )
            ],
            'Course Category and Criteria updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!($category = $this->courseCategoryRepo->findById($id))) {
            return $this->apiResponse(
                [],
                'Course Category Not Found',
                'error',
                404
            );
        }
        if ($category->courses()->count() > 0) {
            return $this->apiResponse(
                [],
                'Course Category is associated with courses',
                'error',
                statusCode: 422
            );
        }
        $this->courseCategoryRepo->delete($id);

        return $this->apiResponse([], 'Course Category deleted successfully');
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        return SearchCategoryResource::collection(
            $this->courseCategoryRepo->searchCourseCategories()
        )->additional([
            'meta' => [
                'total' => $this->courseCategoryRepo->searchCourseCategoryCount()
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function searchCourseCategoriesWithArray(): JsonResponse
    {
        return apiResponse(
            $this->courseCategoryRepo->searchCourseCategoriesWithArray()
        );
    }

    public function transferToOther(
        TransferToNewCategoryRequest $request
    ): JsonResponse {
        if (
            $this->courseCategoryRepo
                ->findById($request->current_id)
                ?->courses()
                ->count() > 0
        ) {
            $this->courseRepo->updateTheCourseCategoriesToNew(
                $request->current_id,
                $request->new_id
            );

            return $this->apiResponse(
                [],
                'Courses updated with new course category id'
            );
        }

        return $this->apiResponse([], 'Nothing to update');
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function listForPackageCreation(): AnonymousResourceCollection
    {
        return CourseCategoriesForPackageCreationResource::collection(
            $this->courseCategoryRepo->categoriesWithCourses()
        );
    }

    /**
     * @param CourseCategory $category
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function coursesPerformance(CourseCategory $category)
    {
        $total = $category
            ->courses()
            ->select(['id', 'course_name'])
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(
                    'course_name',
                    'LIKE',
                    request('search') . '%'
                )
            )
            ->with([
                'enrollments' => function ($query) {
                    $query
                        ->select(['package_id', 'batch_id', 'course_id'])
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
                'enrollments',
                'student_assignments',
                'student_assignments as submitted_student_assignments' => function (
                    Builder $query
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
                'enrollments as number_of_students_submitted_assignments' => function (
                    Builder $query
                ) {
                    $query
                        ->whereRelation(
                            'studentAssignments',
                            'status',
                            '=',
                            StudentAssignment::STATUS_SUBMITTED
                        )
                        ->orWhereRelation(
                            'studentAssignments',
                            'status',
                            '=',
                            StudentAssignment::STATUS_EVALUATED
                        );
                },
                'enrollments as number_of_students_who_have_student_assignments' => function (
                    Builder $query
                ) {
                    $query->whereHas('studentAssignments');
                }
            ])
            ->count();
        return CategoriesCoursesResource::collection(
            $category
                ->courses()
                ->select(['id', 'course_name'])
                ->when(
                    !is_null(request('search')),
                    fn(Builder $builder) => $builder->where(
                        'course_name',
                        'LIKE',
                        request('search') . '%'
                    )
                )
                ->with([
                    'enrollments' => function ($query) {
                        $query
                            ->select(['package_id', 'batch_id', 'course_id'])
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
                    'enrollments',
                    'student_assignments',
                    'student_assignments as submitted_student_assignments' => function (
                        Builder $query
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
                    'enrollments as number_of_students_submitted_assignments' => function (
                        Builder $query
                    ) {
                        $query
                            ->whereRelation(
                                'studentAssignments',
                                'status',
                                '=',
                                StudentAssignment::STATUS_SUBMITTED
                            )
                            ->orWhereRelation(
                                'studentAssignments',
                                'status',
                                '=',
                                StudentAssignment::STATUS_EVALUATED
                            );
                    },
                    'enrollments as number_of_students_who_have_student_assignments' => function (
                        Builder $query
                    ) {
                        $query->whereHas('studentAssignments');
                    }
                ])
                ->cursorPaginate(
                    !is_null(request('rows')) ? (int) request('rows') : 15,
                    ['id', 'course_name']
                )
        )->additional([
            'meta' => [
                'total' => $total
            ]
        ]);
    }

    /**
     * @param CourseCategory $category
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function coursesPerformanceTotal(CourseCategory $category)
    {
        $courses = $category
            ->courses()
            ->with([
                'enrollments' => function ($query) {
                    $query
                        ->select(['package_id', 'batch_id', 'course_id'])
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
                'enrollments',
                'enrollments as number_of_students_submitted_assignments' => function (
                    Builder $query
                ) {
                    $query
                        ->whereRelation(
                            'studentAssignments',
                            'status',
                            '=',
                            StudentAssignment::STATUS_SUBMITTED
                        )
                        ->orWhereRelation(
                            'studentAssignments',
                            'status',
                            '=',
                            StudentAssignment::STATUS_EVALUATED
                        );
                },
                'student_assignments',
                'student_assignments as submitted_student_assignments_count' => function (
                    $query
                ) {
                    $query->where(
                        'student_assignments.status',
                        '=',
                        StudentAssignment::STATUS_SUBMITTED
                    );
                }
            ])
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(
                    'course_name',
                    'LIKE',
                    request('search') . '%'
                )
            )
            ->paginate(!is_null(request('rows')) ? (int) request('rows') : 10, [
                'id',
                'course_name'
            ]);

        return apiResponse([
            'total_number_of_students' => $courses->sum('enrollments_count'),
            'submitted_assignments_percentage' => calculateThePercentage(
                $courses->sum('student_assignments_count'),
                $courses->sum('submitted_student_assignments_count')
            ),
            'total_number_of_students_who_submitted_the_assignments' => $courses->sum(
                'number_of_students_submitted_assignments'
            ),
            'total_number_of_students_who_submitted_the_assignments_percentage' => calculateThePercentage(
                $courses->sum('enrollments_count'),
                $courses->sum('number_of_students_submitted_assignments')
            ),
            'total_number_of_students_where_submitted_assignments_is_40_or_above' => $this->calculateTotalStudentsWhoSubmittedAssignmentsPercentageIs40OrAbove(
                $courses
            ),
            'total_percentage_of_students_where_submitted_assignments_is_40_or_above' => calculateThePercentage(
                $courses->sum('enrollments_count'),
                $this->calculateTotalStudentsWhoSubmittedAssignmentsPercentageIs40OrAbove(
                    $courses
                )
            ),
            'total_number_of_students_submitted_assignments_is_zero' => $this->calculateTotalStudentsWhoSubmittedAssignmentsIsZero(
                $courses
            ),
            'total_percentage_of_students_submitted_assignments_is_zero' => calculateThePercentage(
                $courses->sum('enrollments_count'),
                $this->calculateTotalStudentsWhoSubmittedAssignmentsIsZero(
                    $courses
                )
            ),
            'total_percentage_of_students_submitted_assignments_excluding_package_is_zero' => $this->calculateThePercentageOfStudentsWhereStudentAssignmentsIsZeroExculdingPackage(
                $courses
            )
        ]);
    }

    public function calculateTotalStudentsWhoSubmittedAssignmentsPercentageIs40OrAbove(
        $courses
    ): int {
        $totalStudentWhoSubmittedAssignmentsPercentage40OrAbove = 0;
        foreach ($courses as $course) {
            $totalStudentWhoSubmittedAssignmentsPercentage40OrAbove += $course->enrollments
                ->filter(function ($value, $key) {
                    if ($value['student_assignments_count'] !== 0) {
                        return ($value['submitted_assignments_count'] /
                            $value['student_assignments_count']) *
                            100 >
                            40;
                    }
                })
                ->count();
        }

        return $totalStudentWhoSubmittedAssignmentsPercentage40OrAbove;
    }

    /**
     * @param $courses
     * @return int
     */
    public function calculateTotalStudentsWhoSubmittedAssignmentsIsZero(
        $courses
    ): int {
        $totalStudentWhoSubmittedAssignmentsIsZero = 0;
        foreach ($courses as $course) {
            $totalStudentWhoSubmittedAssignmentsIsZero += $course->enrollments
                ->filter(function ($value, $key) {
                    return $value['student_assignments_count'] ===
                        $value['un_submitted_assignments_count'];
                })
                ->count();
        }

        return $totalStudentWhoSubmittedAssignmentsIsZero;
    }

    private function calculateThePercentageOfStudentsWhereStudentAssignmentsIsZeroExculdingPackage(
        $courses
    ) {
        $totalEnrollmentsCount = 0;
        foreach ($courses as $course) {
            $totalEnrollmentsCount += $course->enrollments
                ->whereNull('package_id')
                ->whereNotNull('batch_id')
                ->count();
        }

        $totalStudentWhoSubmittedAssignmentsIsZero = 0;
        foreach ($courses as $course) {
            $totalStudentWhoSubmittedAssignmentsIsZero += $course->enrollments
                ->whereNull('package_id')
                ->whereNotNull('batch_id')
                ->filter(function ($value, $key) {
                    return $value['student_assignments_count'] ===
                        $value['un_submitted_assignments_count'];
                })
                ->count();
        }

        return calculateThePercentage(
            $totalEnrollmentsCount,
            $totalStudentWhoSubmittedAssignmentsIsZero
        );
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->courseCategoryRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->courseCategoryRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->courseCategoryRepo->allWithSearchCountWithPreviousPageCursor(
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
}

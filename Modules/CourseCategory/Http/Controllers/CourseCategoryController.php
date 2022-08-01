<?php

namespace Modules\CourseCategory\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Course\Entities\Course;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\CourseBatch\Entities\CourseBatch;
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
        return CourseCategoryResponse::collection(
            $this->courseCategoryRepo->allWithSearch(relations: ['courses'])
        )->additional([
            'meta' => [
                'total_course_category' => $this->courseCategoryRepo->total_course_category(),
                'total_active_course_category' => $this->courseCategoryRepo->total_active_course_category(),
                'total_deactive_course_category' => $this->courseCategoryRepo->total_deactive_course_category()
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
     * @param $id
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function coursesPerformance($id)
    {
        if (!($category = $this->courseCategoryRepo->findById($id))) {
            return $this->apiResponse(
                [],
                'Course Category Not Found',
                'error',
                404
            );
        }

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
                ->paginate(
                    !is_null(request('rows')) ? (int) request('rows') : 10,
                    ['id', 'course_name']
                )
        );
    }

    /**
     * @param $id
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function coursesPerformanceTotal($id)
    {
        if (!($category = $this->courseCategoryRepo->findById($id))) {
            return $this->apiResponse(
                [],
                'Course Category Not Found',
                'error',
                404
            );
        }
        $courses = $category
            ->courses()
            ->withCount(['enrollments', 'student_assignments'])
            ->with(['student_assignments', 'enrollments'])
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
            'submitted_assignments_percentage' => $this->calculateTotalSubmittedAssignmentsPercentage(
                $courses
            ),
            'total_number_of_students_who_submitted_the_assignments' => $this->calculateTotalStudentsWhoSubmittedAssignments(
                $courses
            ),
            'total_number_of_students_who_submitted_the_assignments_percentage' => $this->calculateTotalStudentsWhoSubmittedAssignmentsPercentage(
                $courses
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

    /**
     * @param $courses
     * @return float|int
     */
    public function calculateTotalSubmittedAssignmentsPercentage(
        $courses
    ): float|int {
        $totalStudentAssignments = $courses->sum('student_assignments_count');
        $totalSubmittedStudentAssignments = 0;
        foreach ($courses as $course) {
            $totalSubmittedStudentAssignments += $course->student_assignments
                ->where('status', '=', StudentAssignment::STATUS_SUBMITTED)
                ->count();
        }

        return calculateThePercentage(
            $totalStudentAssignments,
            $totalSubmittedStudentAssignments
        );
    }

    /**
     * @param $courses
     * @return float|int
     */
    public function calculateTotalStudentsWhoSubmittedAssignmentsPercentage(
        $courses
    ): float|int {
        $totalStudentWithAssignments = 0;
        foreach ($courses as $course) {
            $totalStudentWithAssignments += $course
                ->enrollments()
                ->whereHas('studentAssignments')
                ->count();
        }
        $totalStudentWhoSubmittedAssignments = 0;
        foreach ($courses as $course) {
            $totalStudentWhoSubmittedAssignments += $course
                ->enrollments()
                ->whereRelation(
                    'studentAssignments',
                    'status',
                    '=',
                    StudentAssignment::STATUS_SUBMITTED
                )
                ->count();
        }

        return calculateThePercentage(
            $totalStudentWithAssignments,
            $totalStudentWhoSubmittedAssignments
        );
    }

    public function calculateTotalStudentsWhoSubmittedAssignmentsPercentageIs40OrAbove(
        $courses
    ): int {
        $totalStudentWhoSubmittedAssignmentsPercentage40OrAbove = 0;
        foreach ($courses as $course) {
            $totalStudentWhoSubmittedAssignmentsPercentage40OrAbove += $this->calculateTheNumberOfStudentsWith40PercentOrMoreSubmission(
                $course
                    ->enrollments()
                    ->select('id')
                    ->withCount(['studentAssignments'])
                    ->get()
            );
        }

        return $totalStudentWhoSubmittedAssignmentsPercentage40OrAbove;
    }

    public function calculateTotalStudentsWhoSubmittedAssignments($courses): int
    {
        $totalStudentsWhoSubmittedAssignments = 0;
        foreach ($courses as $course) {
            $totalStudentsWhoSubmittedAssignments += $course
                ->enrollments()
                ->whereRelation(
                    'studentAssignments',
                    'status',
                    '=',
                    StudentAssignment::STATUS_SUBMITTED
                )
                ->count();
        }

        return $totalStudentsWhoSubmittedAssignments;
    }

    /**
     * @param $enrollments
     * @return int
     */
    public function calculateTheNumberOfStudentsWith40PercentOrMoreSubmission(
        $enrollments
    ): int {
        $studentCountWith40PercentOrMoreSubmissions = 0;
        foreach ($enrollments as $enrollment) {
            if ($enrollment->student_assignments_count <= 0) {
                continue;
            }

            $studentSubmittedAssignmentsCount = $enrollment
                ->studentAssignments()
                ->select('id')
                ->where('status', '=', StudentAssignment::STATUS_SUBMITTED)
                ->count();
            if ($studentSubmittedAssignmentsCount > 0) {
                $percentageOfSubmittedAssignments = calculateThePercentage(
                    $enrollment->student_assignments_count,
                    $studentSubmittedAssignmentsCount
                );
                if ($percentageOfSubmittedAssignments >= 40) {
                    $studentCountWith40PercentOrMoreSubmissions++;
                }
            }
        }

        return $studentCountWith40PercentOrMoreSubmissions;
    }

    /**
     * @param $courses
     * @return int
     */
    private function calculateTotalStudentsWhoSubmittedAssignmentsIsZero(
        $courses
    ): int {
        $totalStudentWhoSubmittedAssignmentsIsZero = 0;
        foreach ($courses as $course) {
            $totalStudentWhoSubmittedAssignmentsIsZero += $this->calculateTheNumberOfStudentsWithZeroSubmission(
                $course
                    ->enrollments()
                    ->select('id')
                    ->withCount(['studentAssignments'])
                    ->get()
            );
        }

        return $totalStudentWhoSubmittedAssignmentsIsZero;
    }

    /**
     * @param $enrollments
     * @return int
     */
    private function calculateTheNumberOfStudentsWithZeroSubmission(
        $enrollments
    ): int {
        $studentCountWithZeroSubmission = 0;
        foreach ($enrollments as $enrollment) {
            if ($enrollment->student_assignments_count = 0) {
                continue;
            }

            $studentActiveAssignmentsCount = $enrollment
                ->studentAssignments()
                ->select('id')
                ->where('status', '=', StudentAssignment::STATUS_ACTIVE)
                ->count();
            if (
                $enrollment->student_assignments_count = $studentActiveAssignmentsCount
            ) {
                $studentCountWithZeroSubmission++;
            }
        }

        return $studentCountWithZeroSubmission;
    }

    private function calculateThePercentageOfStudentsWhereStudentAssignmentsIsZeroExculdingPackage(
        $courses
    ) {
        $totalEnrollmentsCount = 0;
        foreach ($courses as $course) {
            $totalEnrollmentsCount += $course->enrollments
                ->whereNull('package_id')
                ->count();
        }

        $totalStudentWhoSubmittedAssignmentsIsZero = 0;
        foreach ($courses as $course) {
            $totalStudentWhoSubmittedAssignmentsIsZero += $this->calculateTheNumberOfStudentsWithZeroSubmission(
                $course
                    ->enrollments()
                    ->select('id')
                    ->whereNull('package_id')
                    ->withCount(['studentAssignments'])
                    ->get()
            );
        }

        return calculateThePercentage(
            $totalEnrollmentsCount,
            $totalStudentWhoSubmittedAssignmentsIsZero
        );
    }
}

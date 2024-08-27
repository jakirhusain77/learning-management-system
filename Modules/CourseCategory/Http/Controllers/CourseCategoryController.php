<?php

namespace Modules\CourseCategory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Traits\ActivityLog;
use App\Traits\ActivationAndDeactivationProcess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;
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
use Modules\CourseCategory\Http\Traits\CourseCategoryTrait;
use Modules\CourseCategory\Repositories\Interfaces\CourseCategoryRepositoryInterface;
use Modules\CourseCategoryCriteria\Repositories\Interfaces\CourseCategoryCriteriaRepositoryInterface;
use Modules\Role\Entities\Role;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\CourseCategory\Jobs\CourseCategoryCSVDownloadStart;

class CourseCategoryController extends Controller
{
    use CourseCategoryTrait, ActivationAndDeactivationProcess, ActivityLog;

    public function __construct(
        private CourseCategoryRepositoryInterface $courseCategoryRepo,
        private CourseCategoryCriteriaRepositoryInterface $courseCategoryCriteriaRepo,
        private CourseRepositoryInterface $courseRepo
    ) {}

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
            $request->only(['category_name', 'parent_id', 'updated_by'])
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
        $actionBy = auth()->user();
        activity()
            ->on($category)
            ->by($actionBy)
            ->withProperties([
                'course_category_id' => $category->id
            ])
            ->event('Course Category Deleted')
            ->log('Course Category');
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
     * @return AnonymousResourceCollection
     */
    public function coursesPerformance(
        CourseCategory $category
    ): AnonymousResourceCollection {
        $rows = 10;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $total = $this->searchAndFilterQueryForCoursePerformance(
            $category
        )->count();
        return CategoriesCoursesResource::collection(
            $this->searchAndFilterQueryForCoursePerformance(
                $category
            )->cursorPaginate($rows)
        )->additional([
            'meta' => [
                'total' => $total,
                'range' => $this->calculateCoursePerformanceRangeForCursor(
                    $category,
                    $total,
                    $rows
                )
            ]
        ]);
    }

    /**
     * @param CourseCategory $category
     * @return JsonResponse
     */
    public function coursesPerformanceTotal(
        CourseCategory $category
    ): JsonResponse {
        $courses = $this->searchAndFilterQueryForCoursePerformance(
            $category
        )->get(['id', 'course_name']);

        return apiResponse([
            'total_number_of_students' => $courses->sum('enrollments_count'),
            'submitted_assignments_percentage' => calculateThePercentage(
                $courses->sum('student_assignments_count'),
                $courses->sum('submitted_student_assignments')
            ),
            'total_number_of_students_who_submitted_the_assignments' => $courses->sum(
                'number_of_students_submitted_assignments'
            ),
            'total_number_of_students_who_submitted_the_assignments_percentage' => calculateThePercentage(
                $courses->sum('enrollments_count'),
                $courses->sum('number_of_students_submitted_assignments')
            ),
            'total_number_of_students_where_submitted_assignments_is_40_or_above' =>
            $this->calculateTotalStudentsWhoSubmittedAssignmentsPercentageIs40OrAbove(
                $courses
            ),
            'total_percentage_of_students_where_submitted_assignments_is_40_or_above' => calculateThePercentage(
                $courses->sum('enrollments_count'),
                $this->calculateTotalStudentsWhoSubmittedAssignmentsPercentageIs40OrAbove(
                    $courses
                )
            ),
            'total_number_of_students_submitted_assignments_is_zero' =>
            $this->calculateTotalStudentsWhoSubmittedAssignmentsIsZero(
                $courses
            ),
            'total_percentage_of_students_submitted_assignments_is_zero' => calculateThePercentage(
                $courses->sum('enrollments_count'),
                $this->calculateTotalStudentsWhoSubmittedAssignmentsIsZero(
                    $courses
                )
            ),
            'total_percentage_of_students_submitted_assignments_excluding_package_is_zero' =>
            $this->calculateThePercentageOfStudentsWhereStudentAssignmentsIsZeroExculdingPackage(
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
     * @param Request $request
     * @return JsonResponse
     */
    public function changeStatus(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'category_ids' => ['required', 'array'],
            'category_ids.*' => ['exists:course_categories,id'],
            'comment' => ['required', 'string'],
            'status' => ['required', 'in:activate,deactivate']
        ])->validate();

        if ($request['status'] === 'deactivate') {
            CourseCategory::query()
                ->whereIn('id', $request['category_ids'])
                ->update(['status' => CourseCategory::DEACTIVE]);

            // Deactivate Users
            $this->addActivityLogsAndComments(
                $request['category_ids'],
                $request,
                'category_activation_and_deactivation',
                CourseCategory::class,
                'category deactivated',
                0
            );

            return apiResponse(
                [],
                'categories deactivated successfully',
                statusCode: 200
            );
        }

        CourseCategory::query()
            ->whereIn('id', $request['category_ids'])
            ->update(['status' => CourseCategory::ACTIVE]);

        // Activate Users
        $this->addActivityLogsAndComments(
            $request['category_ids'],
            $request,
            'category_activation_and_deactivation',
            CourseCategory::class,
            'category activated',
            1
        );

        return apiResponse(
            [],
            'categories activated successfully',
            statusCode: 200
        );
    }
    public function export(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
        ])->validate();
        CourseCategoryCSVDownloadStart::dispatch(
            $request?->user(),
            $request?->all(),
            $data['data'] ?? []
        )->onQueue('default_medium');
        return apiResponse('', 'Course Category Csv file exporting started');
    }
}

<?php

namespace Modules\CourseCategory\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\CourseCategory\Http\Requests\Store;
use Modules\CourseCategory\Http\Requests\TransferToNewCategoryRequest;
use Modules\CourseCategory\Http\Requests\UpdateRequest;
use Modules\CourseCategory\Http\Resources\CategoriesCoursesResource;
use Modules\CourseCategory\Http\Resources\CourseCategoriesForPackageCreationResource;
use Modules\CourseCategory\Http\Resources\CourseCategoryResponse;
use Modules\CourseCategory\Repositories\Interfaces\CourseCategoryRepositoryInterface;
use Modules\CourseCategoryCriteria\Repositories\Interfaces\CourseCategoryCriteriaRepositoryInterface;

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
            $this->courseCategoryRepo->allWithSearch()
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
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        $data = $this->courseCategoryRepo->searchCourseCategories();
        if (!is_null(request('except'))) {
            $rejected = $data->reject(function ($item) {
                return $item['id'] == request('except');
            });

            return $this->apiResponse($rejected->values()->all());
        }

        return $this->apiResponse($data);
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
                ->when(
                    !is_null(request('search')),
                    fn(Builder $builder) => $builder->where(
                        'course_name',
                        'LIKE',
                        request('search') . '%'
                    )
                )
                ->with(['student_assignments', 'enrollments'])
                ->paginate(
                    !is_null(request('rows')) ? (int) request('rows') : 10,
                    ['id', 'course_name']
                )
        );
    }
}

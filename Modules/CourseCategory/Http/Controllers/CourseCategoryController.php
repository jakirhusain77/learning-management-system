<?php

namespace Modules\CourseCategory\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\CourseCategory\Http\Requests\Store;
use Modules\CourseCategory\Http\Resources\CourseCategoryResponse;
use Modules\CourseCategory\Repositories\Interfaces\CourseCategoryRepositoryInterface;

class CourseCategoryController extends Controller
{
    private CourseCategoryRepositoryInterface $courseCategoryRepo;

    public function __construct(
        CourseCategoryRepositoryInterface $courseCategoryRepo
    ) {
        $this->courseCategoryRepo = $courseCategoryRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return CourseCategoryResponse::collection(
            $this->courseCategoryRepo->all()
            $this->courseCategoryRepo->allWithSearch()
        );
    }

    /**
     * @param Store $request
     * @return JsonResponse
     */
    public function store(Store $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $id = $this->courseCategoryRepo->create($request->all());
        $courseCategory = $this->courseCategoryRepo->findById($id->id);
        return $this->apiResponse(
            [
                'course_category' => CourseCategoryResponse::make(
                    $courseCategory
                )
            ],
            'Course Category created successfully',
            statusCode: 201
        );
    }

    /**
     * @param Store $request
     * @param $id
     * @return JsonResponse
     */
    public function update(Store $request, $id): JsonResponse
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

        $this->courseCategoryRepo->update($id, $request->all());

        return $this->apiResponse(
            [
                'course_category' => CourseCategoryResponse::make(
                    $courseCategory->fresh()
                )
            ],
            'Course Category updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->courseCategoryRepo->findById($id)) {
            return $this->apiResponse(
                [],
                'Course Category Not Found',
                'error',
                404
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
        return $this->apiResponse(
            $this->courseCategoryRepo->searchCourseCategories()
        );
    }
}

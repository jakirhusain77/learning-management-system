<?php

namespace Modules\CourseCriteria\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\CourseCriteria\Http\Requests\Store;
use Modules\CourseCriteria\Http\Requests\Update;
use Modules\CourseCriteria\Http\Resources\CourseCriteriaResourse;
use Modules\CourseCriteria\Http\Traits\CourseCriteriaTrait;

class CourseCriteriaController extends Controller
{
    use CourseCriteriaTrait;

    /**
     * @param Store $request
     * @return JsonResponse
     */
    public function store(Store $request): JsonResponse
    {
        return apiResponse(
            [
                'course_criteria' => CourseCriteriaResourse::make(
                    $this->createCourseCriteria($request)->fresh()
                )
            ],
            'Course Criteria created successfully',
            statusCode: 201
        );
    }

    /**
     * @param Update $request
     * @param $id
     * @return JsonResponse
     */
    public function update(Update $request, $id): JsonResponse
    {
        if (!$this->courseCriteriaRepo->findById($id)) {
            return apiResponse([], 'Course Criteria Not Found', 'error', 404);
        }

        $this->updateCourseCriteria($request, $id);

        return apiResponse(
            [
                'course_criteria' => CourseCriteriaResourse::make(
                    $this->courseCriteriaRepo->findById($id)
                )
            ],
            'Course Criteria updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->courseCriteriaRepo->findById($id)) {
            return apiResponse([], 'Course Criteria Not Found', 'error', 404);
        }
        $this->courseCriteriaRepo->delete($id);
        return apiResponse([], 'Course Criteria deleted successfully');
    }
}

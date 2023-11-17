<?php

namespace Modules\CourseCriteria\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\CourseCriteria\Http\Requests\Store;
use Modules\CourseCriteria\Http\Requests\StoreBootcampCourseCriteriaRequest;
use Modules\CourseCriteria\Http\Requests\Update;
use Modules\CourseCriteria\Http\Requests\UpdateBootcampCourseCriteriaRequest;
use Modules\CourseCriteria\Http\Resources\CourseCriteriaResourse;
use Modules\CourseCriteria\Http\Traits\CourseCriteriaTrait;

class BootcampCourseCriteriaController extends Controller
{
    use CourseCriteriaTrait;

    /**
     * @param StoreBootcampCourseCriteriaRequest $request
     * @return JsonResponse
     */
    public function store(
        StoreBootcampCourseCriteriaRequest $request
    ): JsonResponse {
        return apiResponse(
            [
                'course_criteria' => CourseCriteriaResourse::make(
                    $this->createCourseCriteria($request)->fresh()
                )
            ],
            'Bootcamp Course Criteria created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateBootcampCourseCriteriaRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function update(
        UpdateBootcampCourseCriteriaRequest $request,
        $id
    ): JsonResponse {
        if (!$this->courseCriteriaRepo->findById($id)) {
            return apiResponse(
                [],
                'Bootcamp Course Criteria Not Found',
                'error',
                404
            );
        }

        $this->updateCourseCriteria($request, $id);

        return apiResponse(
            [
                'course_criteria' => CourseCriteriaResourse::make(
                    $this->courseCriteriaRepo->findById($id)
                )
            ],
            'Bootcamp Course Criteria updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->courseCriteriaRepo->findById($id)) {
            return apiResponse(
                [],
                'Bootcamp Course Criteria Not Found',
                'error',
                404
            );
        }

        $actionBy = auth()->user();
        $courseCrit = $this->courseCriteriaRepo->findById($id);
        activity()
            ->on($courseCrit)
            ->by($actionBy)
            ->withProperties([
                'course_criteria_id' => $courseCrit->id
            ])
            ->event('Bootcamp Course Criteria Deleted')
            ->log('Bootcamp Course Criteria Deleted');


        $this->courseCriteriaRepo->delete($id);
        return apiResponse([], 'Bootcamp Course Criteria deleted successfully');
    }
}

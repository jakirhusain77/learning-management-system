<?php

namespace Modules\CourseCriteria\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\CourseCriteria\Http\Requests\Store;
use Modules\CourseCriteria\Http\Requests\Update;
use Modules\CourseCriteria\Http\Resources\CourseCriteriaResourse;
use Modules\CourseCriteria\Http\Resources\CourseCriteriaResponse;
use Modules\CourseCriteria\Repositories\Interfaces\CourseCriteriaRepositoryInterface;

class CourseCriteriaController extends Controller
{
    private CourseCriteriaRepositoryInterface $courseCriteriaRepository;

    public function __construct(
        CourseCriteriaRepositoryInterface $courseCriteriaRepository
    ) {
        $this->courseCriteriaRepository = $courseCriteriaRepository;
    }

    /**
     * @param Store $request
     * @return JsonResponse
     */
    public function store(Store $request): JsonResponse
    {
        $courseCriteria = $this->courseCriteriaRepository->create(
            $request->all()
        );

        return $this->apiResponse(
            [
                'course_criteria' => CourseCriteriaResourse::make(
                    $courseCriteria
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
        if (!$this->courseCriteriaRepository->findById($id)) {
            return $this->apiResponse(
                [],
                'Course Criteria Not Found',
                'error',
                404
            );
        }

        $this->courseCriteriaRepository->update($id, $request->all());
        return $this->apiResponse(
            [
                'course_criteria' => CourseCriteriaResourse::make(
                    $this->courseCriteriaRepository->findById($id)
                )
            ],
            'Course Criteria updated successfully'
        );
    }
}

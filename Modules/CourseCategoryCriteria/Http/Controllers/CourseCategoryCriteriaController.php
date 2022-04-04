<?php

namespace Modules\CourseCategoryCriteria\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\CourseCategoryCriteria\Http\Requests\Store;
use Modules\CourseCategoryCriteria\Http\Requests\Update;
use Modules\CourseCategoryCriteria\Http\Resources\CourseCategoryCriteriaResourse;
use Modules\CourseCategoryCriteria\Repositories\Interfaces\CourseCategoryCriteriaRepositoryInterface;

class CourseCategoryCriteriaController extends Controller
{
    private CourseCategoryCriteriaRepositoryInterface $courseCategoryCriteriaRepo;

    public function __construct(
        CourseCategoryCriteriaRepositoryInterface $courseCategoryCriteriaRepo
    ) {
        $this->courseCategoryCriteriaRepo = $courseCategoryCriteriaRepo;
    }

    /**
     * @param Store $request
     * @return JsonResponse
     */
    public function store(Store $request): JsonResponse
    {
        $courseCriteria = $this->courseCategoryCriteriaRepo->create(
            $request
                ->safe()
                ->only([
                    'category_id',
                    'minimum_exercises',
                    'each_exercises_marks',
                    'min_attempt_exercises_percent',
                    'no_writing_assignments',
                    'writing_assignments_marks',
                    'lms_mcq',
                    'pass_marks_needed_percent',
                    'pass_marks_needed',
                    'total_marks'
                ])
        );

        return $this->apiResponse(
            [
                'course_category_criteria' => CourseCategoryCriteriaResourse::make(
                    $courseCriteria
                )
            ],
            'Course Category Criteria created successfully',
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
        if (!$this->courseCategoryCriteriaRepo->findById($id)) {
            return $this->apiResponse(
                [],
                'Course Category Criteria Not Found',
                'error',
                404
            );
        }

        $this->courseCategoryCriteriaRepo->update(
            $id,
            $request
                ->safe()
                ->only([
                    'minimum_exercises',
                    'each_exercises_marks',
                    'min_attempt_exercises_percent',
                    'no_writing_assignments',
                    'writing_assignments_marks',
                    'lms_mcq',
                    'pass_marks_needed_percent',
                    'pass_marks_needed',
                    'total_marks'
                ])
        );
        return $this->apiResponse(
            [
                'course_category_criteria' => CourseCategoryCriteriaResourse::make(
                    $this->courseCategoryCriteriaRepo->findById($id)
                )
            ],
            'Course Category Criteria updated successfully'
        );
    }
}

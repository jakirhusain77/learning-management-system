<?php

namespace Modules\CourseCriteria\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\CourseCriteria\Http\Requests\Store;
use Modules\CourseCriteria\Http\Requests\Update;
use Modules\CourseCriteria\Http\Resources\CourseCriteriaResourse;
use Modules\CourseCriteria\Repositories\Interfaces\CourseCriteriaRepositoryInterface;

class CourseCriteriaController extends Controller
{
    private CourseCriteriaRepositoryInterface $courseCriteriaRepo;

    public function __construct(
        CourseCriteriaRepositoryInterface $courseCriteriaRepo
    ) {
        $this->courseCriteriaRepo = $courseCriteriaRepo;
    }

    /**
     * @param Store $request
     * @return JsonResponse
     */
    public function store(Store $request): JsonResponse
    {
        $courseCriteria = $this->courseCriteriaRepo->create(
            $request
                ->safe()
                ->only([
                    'course_id',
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
        if (!$this->courseCriteriaRepo->findById($id)) {
            return $this->apiResponse(
                [],
                'Course Criteria Not Found',
                'error',
                404
            );
        }

        $this->courseCriteriaRepo->update(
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
            return $this->apiResponse(
                [],
                'Course Criteria Not Found',
                'error',
                404
            );
        }
        $this->courseCriteriaRepo->delete($id);
        return $this->apiResponse([], 'Course Criteria deleted successfully');
    }
}

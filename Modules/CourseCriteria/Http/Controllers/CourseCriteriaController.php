<?php

namespace Modules\CourseCriteria\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCriteria\Entities\CourseCriteria;
use Modules\CourseCriteria\Http\Requests\Store;
use Modules\CourseCriteria\Http\Requests\Update;
use Modules\CourseCriteria\Http\Resources\CourseCriteriaResourse;
use Modules\CourseCriteria\Http\Traits\CourseCriteriaTrait;
use Spatie\Activitylog\Models\Activity;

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
        $topicDocDetail = $this->courseCriteriaRepo->findById($id);
        $subject_id = $topicDocDetail->id;
        
        if (!$this->courseCriteriaRepo->findById($id)) {
            return apiResponse([], 'Course Criteria Not Found', 'error', 404);
        }
        $this->courseCriteriaRepo->delete($id);

        // Create the activity log
                Activity::create([
                    'log_name' => 'Course Criteria deleted',
                    'description' => 'Course Criteria deleted by ' . auth()->user()->first_name .' '.auth()->user()->last_name,
                    'subject_type' => CourseCriteria::class,
                    'event' => 'Course Criteria deleted successfully',
                    'causer_type' => User::class,
                    'subject_id' => $subject_id,
                    'causer_id' => auth()->user()->id,
                ]);
        //end Add logs 
        return apiResponse([], 'Course Criteria deleted successfully');
    }
}

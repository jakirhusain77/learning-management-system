<?php

namespace Modules\CourseCriteria\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Modules\Course\Entities\Course;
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
        Activity::create([
            'log_name' => 'Course Criteria Added',
            'description' => "Course Criteria Added With Minimum Exercises : " . ($request->minimum_exercises ?? 'null') . ",
                Each Exercises Marks : " . ($request->each_exercises_marks ?? 'null') . ",
                Min Attempt Exercises Percent : " . ($request->min_attempt_exercises_percent ?? 'null') . ",
                No Writing Assignments : " . ($request->no_writing_assignments ?? 'null') . ",
                Writing Assignments Marks : " . ($request->writing_assignments_marks ?? 'null') . ",
                Lms Mcq : " . ($request->lms_mcq ?? 'null') . ",
                Pass Marks Needed Percent : " . ($request->pass_marks_needed_percent ?? 'null') . ",
                Pass Marks Needed : " . ($request->pass_marks_needed ?? 'null') . ",
                Total Marks : " . ($request->total_marks ?? 'null'),
            'subject_type' => Course::class,
            'event' => 'Course Criteria Added Successfully',
            'causer_type' => User::class,
            'subject_id' => $request->course_id,
            'causer_id' => auth()->user()->id,
        ]);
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
        $course_criteria = $this->courseCriteriaRepo->findById($id);
        $course_id = $course_criteria['course_id'];
        $this->updateCourseCriteria($request, $id);
        Activity::create([
            'log_name' => 'Course Criteria Updated',
            'description' => "Course Criteria Updated With Minimum Exercises : " . ($request->minimum_exercises ?? 'null') . ",
                Each Exercises Marks : " . ($request->each_exercises_marks ?? 'null') . ",
                Min Attempt Exercises Percent : " . ($request->min_attempt_exercises_percent ?? 'null') . ",
                No Writing Assignments : " . ($request->no_writing_assignments ?? 'null') . ",
                Writing Assignments Marks : " . ($request->writing_assignments_marks ?? 'null') . ",
                Lms Mcq : " . ($request->lms_mcq ?? 'null') . ",
                Pass Marks Needed Percent : " . ($request->pass_marks_needed_percent ?? 'null') . ",
                Pass Marks Needed : " . ($request->pass_marks_needed ?? 'null') . ",
                Total Marks : " . ($request->total_marks ?? 'null'),
            'subject_type' => Course::class,
            'event' => 'Course Criteria Updated Successfully',
            'causer_type' => User::class,
            'subject_id' => $course_id,
            'causer_id' => auth()->user()->id,
        ]);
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
        // $subject_id = $topicDocDetail->id;
        $course_id = $topicDocDetail['course_id'];
        if (!$this->courseCriteriaRepo->findById($id)) {
            return apiResponse([], 'Course Criteria Not Found', 'error', 404);
        }
        $this->courseCriteriaRepo->delete($id);

        // Create the activity log
        Activity::create([
            'log_name' => 'Course Criteria deleted',
            'description' => "Criteria deleted by " . auth()->user()->first_name . " " . auth()->user()->last_name,
            'subject_type' => Course::class,
            'event' => 'Course Criteria deleted successfully',
            'causer_type' => User::class,
            'subject_id' => $course_id,
            'causer_id' => auth()->user()->id,
        ]);
        //end Add logs
        return apiResponse([], 'Course Criteria deleted successfully');
    }
}

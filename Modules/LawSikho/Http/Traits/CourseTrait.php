<?php

namespace Modules\LawSikho\Http\Traits;

use DB;
use Hash;
use Illuminate\Http\JsonResponse;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Course\Entities\Course;
use Modules\Course\Http\Requests\Update;
use Modules\Course\Http\Resources\CourseResource;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\LawSikho\Http\Requests\UpdateCourseRequest;
use Modules\LawSikho\Repositories\Interfaces\StudentRepositoryInterface;
use Str;
use Throwable;

trait CourseTrait
{

    // public function __construct(
    //     protected StudentRepositoryInterface $studentRepo,
    //     protected TagRepositoryInterface $tagRepo,
    // ) {
    // }

    public function course_category()
    {
        $course_categories = CourseCategory::all('id', 'category_name', 'status');
        return $course_categories;
    }

    public function written_assignment_course()
    {
        // $written_assignment_course = Assignment::where('assignment_type', Assignment::TYPE_WRITTEN)->distinct()->groupBy(['course_id'])->get();
        // if(count($written_assignment_course) > 0){
        //     $written_assignment_course = $written_assignment_course->map(function($wac){
        //         $course = Course::where('id', $wac->course_id)->first();
        //         return[
        //             'course_name' => $course->course_name,
        //             'course_id' => $course->id
        //         ];
        //     });
        //     return [
        //         'data' => $written_assignment_course,
        //         'error' => null,
        //         'status' => 1
        //     ];
        // }
        $course = Course::where('course_type', Course::BOOTCAMP_COURSE)->get();
        if(count($course) > 0){
            $ans = [];
            foreach($course as $val){
                array_push($ans, [
                    'course_name' => $val->course_name,
                    'course_id' => $val->id
                ]);
            }
            return [
                'data' => $ans,
                'error' => null,
                'status' => 1
            ];
        }
        return [
            'data' => [],
            'error' => null,
            'status' => 1
        ];
    }

    public function update_course(UpdateCourseRequest $request)
    {
        if (auth()->user()) {
            $request->request->add(['updated_by' => auth()->user()->id]);
        } else {
            $request->request->add(['updated_by' => null]);
        }
        $course = Course::find($request->course_id);

        DB::transaction(function () use ($course, $request) {
            $course->update(
                $request->only(
                    'status',
                    'course_name',
                    'course_category_id',
                    'duration_days',
                    'default_evaluator_id',
                    'default_written_evaluator_id',
                    'student_coach_id',
                    'student_writing_coach_id',
                    'freelance_id',
                    'placement_id',
                    'updated_by'
                )
            );
        });
        return apiResponse(
            [
                'course' => CourseResource::make($course->fresh())
            ],
            'Course updated successfully'
        );
    }

}

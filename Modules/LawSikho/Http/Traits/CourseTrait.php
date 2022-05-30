<?php

namespace Modules\LawSikho\Http\Traits;

use DB;
use Hash;
use Illuminate\Http\JsonResponse;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Course\Entities\Course;
use Modules\CourseCategory\Entities\CourseCategory;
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
        $written_assignment_course = Assignment::where('assignment_type', Assignment::TYPE_WRITTEN)->distinct()->groupBy(['course_id'])->get();
        $written_assignment_course = $written_assignment_course->map(function($wac){
            $course = Course::where('id', $wac->course_id)->first();
            return $course->course_name;
        });
        return $written_assignment_course;
    }

}

<?php

namespace Modules\LawSikho\Http\Traits;

use DB;
use Hash;
use Illuminate\Http\JsonResponse;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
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

}

<?php

namespace Modules\LawSikho\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Course\Entities\Course;
use Modules\LawSikho\Http\Traits\CourseTrait;
use Modules\LawSikho\Http\Traits\EnrollmentTrait;
use Modules\LawSikho\Http\Traits\FileTrait;
use Modules\LawSikho\Http\Traits\StudentTrait;

class LawSikhoController extends Controller
{
    use StudentTrait, CourseTrait, EnrollmentTrait, FileTrait;

    // public function update_course(Course $course)
    // {
    //     return $course;
    // }
}

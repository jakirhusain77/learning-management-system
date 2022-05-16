<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentFrontendEnrollment\Http\Traits\CourseAssignmentTrait;

class StudentFrontendEnrollmentController extends Controller
{
    use CourseAssignmentTrait;
}

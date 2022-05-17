<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentFrontendEnrollment\Http\Traits\AssignmentCSATTrait;

class AssignmentCSATController extends Controller
{
    use AssignmentCSATTrait;
}
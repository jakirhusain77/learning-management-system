<?php

namespace Modules\StudentDashboard\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentDashboard\Http\Traits\StudentDashboardTrait;

class StudentDashboardController extends Controller
{
    use StudentDashboardTrait;
}

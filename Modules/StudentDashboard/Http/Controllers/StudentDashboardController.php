<?php

namespace Modules\StudentDashboard\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentDashboard\Http\Resources\LatestAssignmentResource;
use Modules\StudentDashboard\Http\Traits\StudentDashboardTrait;
use Modules\StudentDashboard\Repositories\Interfaces\StudentDashboardRepositoryInterface;
use Modules\StudentDashboardManagement\Http\Traits\StudentDashboardManagementTrait;

class StudentDashboardController extends Controller
{

    use StudentDashboardTrait;
    use StudentDashboardManagementTrait;   
    
}

<?php

namespace Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Enrollment\Http\Traits\EnrollmentCSVReportTrait;
use Request;
use Throwable;

class EnrollmentCSVReportController extends Controller
{
    use EnrollmentCSVReportTrait;

    public function store(Request $request)
    {
        # code...
    }
}

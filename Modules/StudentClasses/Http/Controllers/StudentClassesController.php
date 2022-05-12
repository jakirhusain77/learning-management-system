<?php

namespace Modules\StudentClasses\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentClasses\Http\Traits\StudentClassesTrait;

class StudentClassesController extends Controller
{
    use StudentClassesTrait;
}

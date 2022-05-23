<?php

namespace Modules\LawSikho\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\LawSikho\Http\Traits\StudentTrait;

class LawSikhoController extends Controller
{
    use StudentTrait;
}

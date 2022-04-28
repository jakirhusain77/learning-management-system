<?php

namespace Modules\CourseCompletionMaster\Http\Controllers;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\CourseCompletionMaster\Http\Resources\CourseCompletionMasterResource;
use Modules\CourseCompletionMaster\Http\Traits\CourseCompletionMasterTrait;
use Modules\CourseCompletionMaster\Repositories\Interfaces\CourseCompletionMasterRepositoryInterface;

class CourseCompletionMasterController extends Controller
{
    use CourseCompletionMasterTrait;
    /**
     * @return mixed
     */
    public function index(): mixed
    {
        return CourseCompletionMasterResource::collection($this->courseCompletionMasterRepo->allWithSearch());
    }



}

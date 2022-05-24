<?php

namespace Modules\LawSikho\Http\Traits;

use DB;
use Hash;
use Illuminate\Http\JsonResponse;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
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
        return 'ok';
    }

}

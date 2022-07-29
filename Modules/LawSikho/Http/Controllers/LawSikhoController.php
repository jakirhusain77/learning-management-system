<?php

namespace Modules\LawSikho\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Course\Entities\Course;
use Modules\LawSikho\Http\Traits\CourseBatchTrait;
use Modules\LawSikho\Http\Traits\CourseTrait;
use Modules\LawSikho\Http\Traits\EnrollmentTrait;
use Modules\LawSikho\Http\Traits\FileTrait;
use Modules\LawSikho\Http\Traits\StudentTrait;
use Modules\LawSikho\Repositories\Interfaces\LawSikhoRepositoryInterface;

class LawSikhoController extends Controller
{
    use StudentTrait, CourseTrait, EnrollmentTrait, FileTrait, CourseBatchTrait;

    public function __construct(
        protected LawSikhoRepositoryInterface $lawsikhoRepo
    ) {
    }

    // public function update_course(Course $course)
    // {
    //     return $course;
    // }
}

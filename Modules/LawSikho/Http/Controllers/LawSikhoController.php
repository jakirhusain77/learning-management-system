<?php

namespace Modules\LawSikho\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\LawSikho\Http\Traits\CourseBatchTrait;
use Modules\LawSikho\Http\Traits\CourseTrait;
use Modules\LawSikho\Http\Traits\EnrollmentTrait;
use Modules\LawSikho\Http\Traits\FileTrait;
use Modules\LawSikho\Http\Traits\StudentTrait;
use Modules\LawSikho\Repositories\Interfaces\LawSikhoRepositoryInterface;
use Modules\LawSikho\Repositories\Interfaces\StudentRepositoryInterface;

class LawSikhoController extends Controller
{
    use StudentTrait, CourseTrait, EnrollmentTrait, FileTrait, CourseBatchTrait;

    public function __construct(
        protected LawSikhoRepositoryInterface $lawsikhoRepo,
        protected StudentRepositoryInterface $studentRepo,
        protected TagRepositoryInterface $tagRepo
    ) {
    }
}

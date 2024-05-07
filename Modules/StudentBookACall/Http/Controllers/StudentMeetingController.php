<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\LawSikho\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\StudentBookACall\Http\Traits\StudentMeetingTrait;

class StudentMeetingController extends Controller
{
    use StudentMeetingTrait;

    public function __construct(
        protected StudentRepositoryInterface $studentRepositoryInterface
    ) {
    }
}

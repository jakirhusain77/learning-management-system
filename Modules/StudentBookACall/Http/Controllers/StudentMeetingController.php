<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Http\Traits\StudentMeetingTrait;
use Modules\StudentBookACall\Repositories\Interfaces\StudentMeetingRepositoryInterface;

class StudentMeetingController extends Controller
{
    use StudentMeetingTrait;

    public function __construct(
        protected StudentMeetingRepositoryInterface $studentMeetingRepository,
    ) {
    }
}

<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Http\Traits\MeetingBookingTrait;
use Modules\StudentBookACall\Repositories\Interfaces\MeetingRepositoryInterface;

class MeetingBookingController extends Controller
{
    use MeetingBookingTrait;

    public function __construct(
        protected MeetingRepositoryInterface $meetingRepository,
    ) {
    }
}

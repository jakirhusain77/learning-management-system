<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Http\Traits\MeetingBookingTrait;
use Modules\StudentBookACall\Repositories\Interfaces\MeetingRepositoryInterface;
use Modules\StudentBookACall\Repositories\Interfaces\PersonalMeetingRepositoryInterface;

class MeetingBookingController extends Controller
{
    use MeetingBookingTrait;


    public function __construct(
        protected MeetingRepositoryInterface $meetingRepository,
        protected PersonalMeetingRepositoryInterface $personalRepository,

    ) {
    }
}

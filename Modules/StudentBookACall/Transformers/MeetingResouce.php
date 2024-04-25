<?php

namespace Modules\StudentBookACall\Transformers;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\StudentBookACall\Entities\BookACallMeetingBooking;

class MeetingResouce extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'event_id' => $this->event_id,
            'today_meeting' => $this->todayMeetings()
        ];
    }

    public function todayMeetings()
    {
        $today = Carbon::today()->toDateString(); // Get today's date

        // Filter meetings for today and future meetings
        return BookACallMeetingBooking::whereDate('start_time', $today) // Filter by today's date
            ->get();
    }
    public function upcommingMeetings()
    {
        $today = Carbon::today()->toDateString(); // Get today's date

        // Filter meetings for today and future meetings
        return BookACallMeetingBooking::whereDate('start_time', $today) // Filter by today's date
            ->get();
    }
}

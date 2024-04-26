<?php

namespace Modules\StudentBookACall\Transformers;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\StudentBookACall\Entities\BookACallMeetingBooking;

class MeetingResource extends JsonResource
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
            'id' => $this->id,
            'event_id' => $this->event_id,
            'today_meeting' => $this->todayMeetings($this->user_id),
            'upcomming_meeting' => $this->futureMeetings($this->user_id),
        ];
    }
    public static function todayMeetings($userId)
    {
        $today = Carbon::today()->toDateString();
        return BookACallMeetingBooking::whereDate('start_time', $today)
            ->where('user_id', $userId)
            ->get();
    }
    public static function futureMeetings($userId)
    {
        $tomorrow = Carbon::tomorrow()->toDateString();
        return BookACallMeetingBooking::whereDate('start_time', '>=', $tomorrow)
            ->where('user_id', $userId)->get();
    }
}

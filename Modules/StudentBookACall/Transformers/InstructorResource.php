<?php

namespace Modules\StudentBookACall\Transformers;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Helpers\TimezoneHelper;

class InstructorResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray($request)
    {
        $instructorId = $this->id;
        $timezone = TimezoneHelper::getUserTimezone($instructorId);

        $onScheduleCount = $this->meetings
            ->where('meeting_date', '>=', Carbon::today($timezone))
            ->where('meeting_status', 'ON_SCHEDULE')
            ->count();

        $cancelledCalls = $this->meetings
            ->where('meeting_status', "CANCELLED")
            ->count();

        $instructorMissedCount = $this->meetings
            ->where('meeting_status', "MISSED")
            ->count();

        $upcomingCalls = $this->meetings
            ->where('meeting_date', '>=', Carbon::tomorrow($timezone))
            ->count();

        $instructorTodayCount = $this->meetings
            ->where('meeting_date', Carbon::today($timezone))
            ->count();

        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'status' => $this->status,
            'on_schedule_calls' => $onScheduleCount,
            'missed_calls' => $instructorMissedCount,
            'upcoming_calls' => $upcomingCalls,
            'cancelled_calls' => $cancelledCalls,
            'today_calls' => $instructorTodayCount,
            'test' => $this->meetings,
            'meeting_connection' => "https://meeting-api.lawsikho.in/" . $this->first_name . "-" . $this->last_name . "-" . $this->id
        ];
    }
}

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

        // Call the count methods from BookACallMeeting model to get the counts
        $onScheduleCount = BookACallMeeting::where('instructor_id', $instructorId)->onSchedule()->count();
        $cancelledCalls = BookACallMeeting::where('meeting_status', "CANCELLED")->where('instructor_id', $instructorId)->count();
        $instructorMissedCount = BookACallMeeting::where('meeting_status', "MISSED")->where('instructor_id', $instructorId)->count();
        $upcomingCalls = BookACallMeeting::where('meeting_date', '>=', Carbon::tomorrow($timezone))->count();
        $instructorTodayCount = BookACallMeeting::where('instructor_id', $instructorId)
            ->where('meeting_date', today())->count();
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'status' => $this->status,
            'on_schedule_count' => $onScheduleCount,
            'missed_count' => $instructorMissedCount,
            'upcoming_count' => $upcomingCalls,
            'cancell_count' => $cancelledCalls,
            'todayMeeting' => $instructorTodayCount,

            'meeting_connection' => "https://meeting-api.lawsikho.in/" . $this->first_name . "-" . $this->last_name . "-" . $this->id
        ];
    }
}

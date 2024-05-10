<?php

namespace Modules\StudentBookACall\Transformers;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\StudentBookACall\Helpers\TimezoneHelper;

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
        $meeting_duration = Carbon::parse($this->start_time)->diffInMinutes(Carbon::parse($this->end_time));
        $timezone = TimezoneHelper::getUserTimezone($request->userId);
        return [
            "meeting_id" => $this->meeting_id,
            "student_name" => $this->student->full_name,
            "group_name" => null,
            "student_email" => $this->student->email,
            "student_phone" => $this->student->phone,
            "meeting_title" => $this->meeting_title,
            "meeting_start_time" => $this->start_time,
            "meeting_end_time" => $this->end_time,
            "meeting_link" => $this->event?->event_link,
            "meeting_duration" => $meeting_duration,
            "meeting_status" => $this->meeting_status,
            "time_zone" =>  $timezone,
            "instructor_feedback" => $this->instructor_comment,
            "feedback_status" => $this->instructor_comment ? "Yes" : "No",
            "student_response" => []
        ];
    }
}

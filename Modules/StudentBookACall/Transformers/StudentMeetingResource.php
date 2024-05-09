<?php

namespace Modules\StudentBookACall\Transformers;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Modules\StudentBookACall\Helpers\TimezoneHelper;

class StudentMeetingResource extends JsonResource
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
        $timezone = TimezoneHelper::getUserTimezone(Auth::user()->id);

        return [
            "meeting_id" => $this->meeting_id,
            "instructor_name" => $this->instructor->full_name,
            "group_name" => null,
            "instructor_email" => $this->instructor->email,
            "instructor_phone" => $this->instructor->phone,
            "meeting_title" => $this->meeting_title,
            "meeting_link" => $this->event?->event_link,
            "meeting_start_time" => $this->start_time,
            "meeting_end_time" => $this->end_time,
            "meeting_duration" => $meeting_duration,
            "meeting_status" => $this->meeting_status,
            "time_zone" =>  $timezone,
            "student_feedback" => $this->student_comment,
            'feedback_status' => $this->student_comment ? "Yes" : "No",


        ];
    }
}

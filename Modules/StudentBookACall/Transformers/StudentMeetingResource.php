<?php

namespace Modules\StudentBookACall\Transformers;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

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

        return [
            "instructor_name" => $this->instructor->full_name,
            "instructor_email" => $this->instructor->email,
            "instructor_phone" => $this->instructor->phone,
            "meeting_title" => $this->meeting_title,
            "meeting_start_time" => $this->start_time,
            "meeting_end_time" => $this->end_time,
            "meeting_link" => $this->meeting_link,
            "meeting_duration" => $meeting_duration,
            "meeting_status" => $this->meeting_status
        ];
    }
}

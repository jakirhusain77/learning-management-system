<?php

namespace Modules\StudentBookACall\Transformers;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\StudentBookACall\Entities\BookACallMeeting;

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

        // Call the count methods from BookACallMeeting model to get the counts
        $onScheduleCount = BookACallMeeting::where('instructor_id', $instructorId)->onSchedule()->count();
        $instructorMissedCount = BookACallMeeting::where('instructor_id', $instructorId)->instructorMissed()->count();
        $studentMissedCount = BookACallMeeting::where('instructor_id', $instructorId)->studentMissed()->count();
        $instructorTodayCount = BookACallMeeting::where('instructor_id', $instructorId)
            ->where('meeting_date', today())->count();
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'status' => $this->status,
            'on_schedule_count' => $onScheduleCount,
            'instructor_missed_count' => $instructorMissedCount,
            'student_missed_count' => $studentMissedCount,
            'todayMeeting' => $instructorTodayCount,
            'meeting_connection' => "https://meeting-api.lawsikho.in/" . $this->first_name . "-" . $this->last_name . "-" . $this->id
        ];
    }
}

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

        // Get the current date and time based on the user's timezone
        $today = Carbon::today($timezone)->toDateString();

        // Initialize counters
        $cancelledCalls = 0;
        $instructorMissedCount = 0;
        $upcomingCalls = 0;
        $instructorTodayCount = 0;
        $passedCalls = 0; // Added for clarity

        // Iterate over meetings once to calculate all the counts
        // $activeMeetings = $this->meetings->where('event_status', BookACallMeeting::ACTIVE_EVENT);

        $activeMeetings = $this->meetings;
            foreach ($activeMeetings as $meeting) {
                $meetingDate = Carbon::parse($meeting->meeting_date)->setTimezone($timezone);

                if ($meeting->meeting_status === 'CANCELLED') {
                    $cancelledCalls++;
                    continue;
                }

                if ($meeting->meeting_status === 'MISSED') {
                    $instructorMissedCount++;
                    continue;
                }

                if ($meeting->meeting_date == $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
                    $instructorTodayCount++;
                }

                if ($meeting->meeting_date < $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
                    $passedCalls++;
                }

                if ($meeting->meeting_date > $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
                    $upcomingCalls++;
                }
            }


        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'status' => $this->status,
            'missed_calls' => $instructorMissedCount,
            'upcoming_calls' => $upcomingCalls,
            'cancelled_calls' => $cancelledCalls,
            'today_calls' => $instructorTodayCount,
            'passed_calls' => $passedCalls, // Return passed calls
            'meeting_connection' => "https://meeting-api.lawsikho.in/" . $this->first_name . "-" . $this->last_name . "-" . $this->id
        ];
    }


}

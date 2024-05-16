<?php

namespace Modules\StudentBookACall\Transformers;

use Illuminate\Http\Resources\Json\JsonResource;
use Modules\StudentBookACall\Entities\BookACallMeeting;

class EventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray($request)
    {
        // Fetch all BookACallMeeting records for the event_id
        $bookACallMeetings = BookACallMeeting::where('event_id', $this->event_id)->get();

        // Determine if any response is submitted
        $isResponseSubmitted = $bookACallMeetings->isNotEmpty() ? "Yes" : "No";

        $data = [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'event_id' => $this->event_id,
            'event_title' => $this->event_title,
            'event_slug' => $this->event_slug,
            'event_link' => $this->event_link,
            'event_length' => $this->event_length,
            'team' => 'Test Team',
            'isResponseSubmitted' => $isResponseSubmitted,
            'time_zone' => 'test'
        ];

        // Include start_time and end_time if BookACallMeeting records exist
        if ($bookACallMeetings->isNotEmpty()) {
            $earliestStartTime = $bookACallMeetings->min('start_time');
            $latestEndTime = $bookACallMeetings->max('end_time');
            $data['start_time'] = $earliestStartTime;
            $data['end_time'] = $latestEndTime;
            $data['timeZone'] = $bookACallMeetings->first()->timeZone;
        }

        // Check if third-party data exists and contains 'bookingFields'
        if ($this->thirdPartyData && isset($this->thirdPartyData['event_type']['bookingFields'])) {
            $data['bookingFields'] = $this->thirdPartyData['event_type']['bookingFields'];
        }
        return $data;
    }
}

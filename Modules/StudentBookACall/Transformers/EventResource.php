<?php

namespace Modules\StudentBookACall\Transformers;

use Illuminate\Http\Resources\Json\JsonResource;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Helpers\TimezoneHelper;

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
        $timezone = TimezoneHelper::getUserTimezone($request->userId);

        // Fetch all BookACallMeeting records for the event_id
        $bookACallMeetings = BookACallMeeting::where('event_id', $this->event_id)->get();

        // Determine if any response is submitted
        $isResponseSubmitted = $bookACallMeetings->isNotEmpty() ? "Yes" : "No";

        // Extract team titles from meetings
        $teamTitles = [];
        if (is_array($this->meetings) || $this->meetings instanceof \Illuminate\Support\Collection) {
            foreach ($this->meetings as $meeting) {
                if (isset($meeting['team']['title'])) {
                    $teamTitles[] = $meeting['team']['title'];
                } elseif (isset($meeting->team->title)) {
                    $teamTitles[] = $meeting->team->title;
                }
            }
        }
        $teamTitle = !empty($teamTitles) ? $teamTitles[0] : null;

        $data = [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'event_id' => $this->event_id,
            'event_title' => $this->event_title,
            'event_slug' => $this->event_slug,
            'event_link' => $this->event_link,
            'event_length' => $this->event_length,
            'team' => $teamTitle,
            'isResponseSubmitted' => $isResponseSubmitted,
            'time_zone' => $timezone,
            'description' => $this->description,
            'schedule_id' => $this->availability?->schedule_id,
            'schedule_title' => $this->availability?->schedule_title
        ];

        // Include start_time and end_time if BookACallMeeting records exist
        if ($bookACallMeetings->isNotEmpty()) {
            $earliestStartTime = $bookACallMeetings->min('start_time');
            $latestEndTime = $bookACallMeetings->max('end_time');
            $data['start_time'] = $earliestStartTime;
            $data['end_time'] = $latestEndTime;
        }

        // Check if third-party data exists and contains 'bookingFields'
        if ($this->thirdPartyData && isset($this->thirdPartyData['event_type']['bookingFields'])) {
            $data['bookingFields'] = $this->thirdPartyData['event_type']['bookingFields'];
        }

        return $data;
    }
}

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
        $isResponseSubmitted = BookACallMeeting::where('event_id', $this->event_id)->exists();
        $data = [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'event_id' => $this->event_id,
            'event_title' => $this->event_title,
            'event_slug' => $this->event_slug,
            'event_link' => $this->event_link,
            'event_length' => $this->event_length,
            'isResponseSubmitted' => $isResponseSubmitted ? "Yes" : "No"
        ];
        // Check if third-party data exists and contains 'bookingFields'
        if ($this->thirdPartyData && isset($this->thirdPartyData['event_type']['bookingFields'])) {
            $data['bookingFields'] = $this->thirdPartyData['event_type']['bookingFields'];
        }
        return $data;
    }
}

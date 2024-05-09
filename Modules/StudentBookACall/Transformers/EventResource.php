<?php

namespace Modules\StudentBookACall\Transformers;

use Illuminate\Http\Resources\Json\JsonResource;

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
        $data = [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'event_id' => $this->event_id,
            'event_title' => $this->event_title,
            'event_slug' => $this->event_slug,
            'event_link' => $this->event_link,
            'event_length' => $this->event_length,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];

        // Check if third-party data exists and contains 'bookingFields'
        if ($this->thirdPartyData && isset($this->thirdPartyData['event_type']['bookingFields'])) {
            $data['bookingFields'] = $this->thirdPartyData['event_type']['bookingFields'];
        }

        return $data;
    }
}

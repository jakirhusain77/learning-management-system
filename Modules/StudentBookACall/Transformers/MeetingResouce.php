<?php

namespace Modules\StudentBookACall\Transformers;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class MeetingResouce extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'event_id' => $this->event_id,
            'event_title' => $this->event_title,
            'event_slug' => $this->event_slug,
            'event_link' => $this->event_link,
        ];
    }
}

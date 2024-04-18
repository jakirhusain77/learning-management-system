<?php

namespace Modules\StudentBookACall\Transformers;

use Illuminate\Http\Resources\Json\JsonResource;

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
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'calendly_link' => $this->calendly_link,
            'meeting_id' => $this->meeting_id,
            'phone' => $this->phone,
            'status' => $this->status,
        ];
    }
}

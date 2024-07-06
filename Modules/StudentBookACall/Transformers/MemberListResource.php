<?php

namespace Modules\StudentBookACall\Transformers;

use Illuminate\Http\Resources\Json\JsonResource;

class MemberListResource extends JsonResource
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
            'id'=>$this->id,
            'meeting_id'=>$this->meeting_id,
            'name'=>$this->full_name,
            'email'=>$this->email,

        ];
    }
}

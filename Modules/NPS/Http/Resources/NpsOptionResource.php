<?php

namespace Modules\NPS\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class NpsOptionResource extends JsonResource
{

    public function toArray($request)
    {
        return [
            'id' => $this->reason_id,
            'options' => $this->NPSFormReason->question,
            'count' => $this->count,
        ];
    }

}
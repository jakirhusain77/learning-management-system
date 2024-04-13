<?php

namespace Modules\NPS\Transformers;

use Illuminate\Http\Resources\Json\JsonResource;

class NPSFormReasonSubQuestionResource extends JsonResource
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
            'name' => $this->question
        ];
    }
}

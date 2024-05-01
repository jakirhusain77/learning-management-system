<?php

namespace Modules\NPS\Transformers;

use Illuminate\Http\Resources\Json\JsonResource;

class NPSFormReasonResource extends JsonResource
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
            'question' => $this->question,
            'options' => NPSFormReasonSubQuestionResource::collection($this->NPSFormSubQuestions)
        ];
    }
}

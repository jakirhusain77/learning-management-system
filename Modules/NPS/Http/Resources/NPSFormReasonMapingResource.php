<?php

namespace Modules\NPS\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class NPSFormReasonMapingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'id',
                    'csat_id',
                    'reason_id',
                    'created_at',
                    'updated_at'
                ])
            ),
            'question' => $this->NPSFormReason->only('id','question')
        ];
    }
}

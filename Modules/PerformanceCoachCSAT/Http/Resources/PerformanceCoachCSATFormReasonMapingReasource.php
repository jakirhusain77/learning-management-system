<?php

namespace Modules\PerformanceCoachCSAT\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class PerformanceCoachCSATFormReasonMapingReasource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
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
            'question' => $this->evaluatorCSATFormReason->only('id', 'question')
        ];
    }
}

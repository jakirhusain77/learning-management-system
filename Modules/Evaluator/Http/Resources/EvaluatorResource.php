<?php

namespace Modules\Evaluator\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class EvaluatorResource extends JsonResource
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
                    'updated_at'
                ])
            ),
            'total_assignments' => count($this->evaluator_listing),
            'pending_assignments' => count($this->evaluator_listing),
            'backlog_assignments' => count($this->evaluator_listing)
        ];
    }
}

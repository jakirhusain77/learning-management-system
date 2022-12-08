<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class PerformanceCoachMasterResource extends JsonResource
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
                Arr::only(parent::toArray($request), ['id'])
            ),
            'pcName' => $this->full_name,
            'currentAllocation' => $this->studentCoach->count(),
            'onSchedule' => $this->studentCoach->count(),
            'missed' => $this->studentCoach->count(),
            'slipped' => $this->studentCoach->count(),
            'upcoming' => $this->studentCoach->count(),
        ];
    }
}

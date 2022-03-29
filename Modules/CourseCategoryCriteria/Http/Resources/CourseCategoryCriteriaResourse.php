<?php

namespace Modules\CourseCategoryCriteria\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class CourseCategoryCriteriaResourse extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return Arr::except(parent::toArray($request), [
            'created_at',
            'updated_at'
        ]);
    }
}

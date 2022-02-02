<?php

namespace Modules\CourseCategory\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class CourseCategoryResponse extends JsonResource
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
            'created_by',
            'updated_by',
            'deleted_at',
            'created_at',
            'updated_at'
        ]);
    }
}

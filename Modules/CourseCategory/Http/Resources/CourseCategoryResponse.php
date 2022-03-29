<?php

namespace Modules\CourseCategory\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\CourseCategoryCriteria\Http\Resources\CourseCategoryCriteriaResourse;

class CourseCategoryResponse extends JsonResource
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
                    'created_at',
                    'updated_at',
                    'deleted_at',
                    'created_by',
                    'updated_by'
                ])
            ),
            'criteria' => CourseCategoryCriteriaResourse::make($this->criteria),
            'total_courses' => $this->courses()?->count(),
            'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}

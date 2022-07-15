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
                Arr::only(parent::toArray($request), [
                    'status',
                    'id',
                    'category_name',
                    'parent_id'
                ])
            ),
            'criteria' => CourseCategoryCriteriaResourse::make($this->criteria),
            'total_courses' => $this->courses()?->count(),
        ];
    }
}

<?php

namespace Modules\Package\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCategory\Http\Resources\CourseCategoryTreeResource;

class PackageShowResource extends JsonResource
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
            'course_categories' => CourseCategoryTreeResource::customCollection(
                CourseCategory::query()
                    ->has('courses')
                    ->get(['id', 'category_name']),
                $this->courses->pluck('course_id')
            ),
            'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}

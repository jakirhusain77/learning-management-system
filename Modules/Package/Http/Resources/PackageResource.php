<?php

namespace Modules\Package\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class PackageResource extends JsonResource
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
                    'id',
                    'name',
                    'duration_days'
                ])
            ),
            'courses' => PackageCourseMappingResource::collection(
                $this->courses
            ),
            'courses_count' => $this->courses_count,
            'enrollments_count' => $this->enrollments->count()
        ];
    }
}

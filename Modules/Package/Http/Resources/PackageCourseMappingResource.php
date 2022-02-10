<?php

namespace Modules\Package\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class PackageCourseMappingResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'course_id',
                    'id',
                    'package_id'
                ])
            ),
            'course' => $this->course?->only('id', 'course_name')
        ];
    }
}

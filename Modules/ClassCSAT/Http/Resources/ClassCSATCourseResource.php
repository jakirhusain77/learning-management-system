<?php

namespace Modules\ClassCSAT\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class ClassCSATCourseResource extends JsonResource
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
                    'class_id',
                    'course_id',
                    'created_at',
                    'updated_at'
                ])
            ),
            'course'=> $this->course->only('id','course_name'),
            'batch' => ClassCSATBatchResource::collection($this->classCourseBatch)
        ];
    }
}

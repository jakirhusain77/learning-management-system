<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
class ClassCourseResource extends JsonResource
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
                    'id',
                    'class_id',
                    'course_id',
                    'created_at',
                    'updated_at'
                ])
            ),
            'course'=> $this->course->only('id','course_name'),
            'batch' => ClassCourseBatchResource::collection($this->classCourseBatch)
        ];
    }
}

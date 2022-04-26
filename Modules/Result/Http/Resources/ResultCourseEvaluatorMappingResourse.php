<?php

namespace Modules\Result\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class ResultCourseEvaluatorMappingResourse extends JsonResource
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
                    'created_at',
                    'updated_at',
                    'course_id'
                ])
            )
        ];
    }
}

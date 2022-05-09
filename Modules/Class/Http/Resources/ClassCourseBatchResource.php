<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
class ClassCourseBatchResource extends JsonResource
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
                    'class_course_mapping_id',
                    'batch_id',
                    'created_at',
                    'updated_at'
                ])
            ),
            // 'batch'=> $this->batch->only('id','batch_date')
        ];
    }
}

<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
class ClassOccurranceDateResource extends JsonResource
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
                    "class_id",
                    "occurrence_id",
                    "uuid",
                    "zoom_sync",
                    "job_id",
                    "manual_sync",
                   
                ])
            ),
            "class_details" => ClassResource::make($this->classes)
        ];
    }
}

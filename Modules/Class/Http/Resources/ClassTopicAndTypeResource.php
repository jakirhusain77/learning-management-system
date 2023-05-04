<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class ClassTopicAndTypeResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'id',
                    'class_id',
                    'created_at',
                    'updated_at'
                ])
            )
        ];
    }
}

<?php

namespace Modules\AssignmentTag\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class TagSearchResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(Arr::except(parent::toArray($request), ['name'])),
            'name' => $this->name
        ];
    }
}

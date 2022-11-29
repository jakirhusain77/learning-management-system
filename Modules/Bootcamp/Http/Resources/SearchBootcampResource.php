<?php

namespace Modules\Bootcamp\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class SearchBootcampResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            $this->merge(Arr::only(parent::toArray($request), ['id', 'name']))
        ];
    }
}

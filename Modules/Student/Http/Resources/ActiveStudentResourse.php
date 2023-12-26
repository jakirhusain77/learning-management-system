<?php

namespace Modules\Student\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\AssignmentTag\Http\Resources\TagResource;

class ActiveStudentResourse extends JsonResource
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
                    'full_name',
                    'email',
                    'phone'
                ])
                ),
            'country_code'=>$this->countryRelation?->phone_code,
        ];
    }
}

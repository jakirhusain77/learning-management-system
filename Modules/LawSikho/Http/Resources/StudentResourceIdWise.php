<?php

namespace Modules\LawSikho\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\AssignmentTag\Http\Resources\TagResource;

class StudentResourceIdWise extends JsonResource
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
                    'phone',
                    'date_of_birth',
                    'father_name',
                    'address',
                    'state',
                    'country',
                    'gender',
                    'city',
                    'pin_code',
                    'lms_id',
                    
                ])
            ),
        ];
    }
}

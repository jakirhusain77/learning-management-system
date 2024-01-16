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
                    'id'=> $this->id,
                    'full_name'=> $this->full_name,
                    'email'=> $this->email,
                    'phone'=> $this->phone,
        ];
            
    }
}

<?php

namespace Modules\Student\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\AssignmentTag\Http\Resources\TagResource;

class StudentResource extends JsonResource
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
            'country_code'=>$this->countryRelation?->phone_code,
            'linkedin_link' => $this->linked_in_link,
            'cv' => $this->cv_title,
            'documents' => $this->id_image,
            'image' => $this->image
            // 'creator' => $this->creator?->only('id', 'first_name', 'last_name'),
            // 'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}

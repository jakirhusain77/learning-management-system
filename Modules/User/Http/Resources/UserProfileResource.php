<?php

namespace Modules\User\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class UserProfileResource extends JsonResource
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
                    'title',
                    'first_name',
                    'last_name',
                    'email',
                    'phone'
                    ])
            ),
            'role' => $this->getRoleNames()[0],
            // 'country_id' => $this->country_id,
            'country' => $this->country?->only('id', 'short', 'name', 'phone_code')
            
        ];
    }
}

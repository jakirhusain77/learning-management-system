<?php

namespace Modules\User\Http\Resources;

use Modules\Role\Http\Resources\RoleResource;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class UserResource extends JsonResource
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
                Arr::except(parent::toArray($request), [
                    'email_verified_at',
                    'created_at',
                    'updated_at',
                    'deleted_at'
                ])
            ),
            'roles' => RoleResource::make($this->getRoleNames())
        ];
    }
}

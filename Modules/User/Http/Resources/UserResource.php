<?php

namespace Modules\User\Http\Resources;

use Modules\Role\Http\Resources\RoleResource;
use Modules\User\Http\Resources\JobRoleMappingResource;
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
                    'deleted_at',
                    'country_id',
                    'created_by',
                    'updated_by'
                ])
            ),
            'roles' => RoleResource::collection($this->roles),
            'job_roles' => JobRoleMappingResource::collection($this->job_roles),
            'creator' => $this->creator?->only('id', 'first_name', 'last_name'),
            'country' => $this->country->only('id', 'short', 'name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}

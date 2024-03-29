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
        $roleNames = $this->getRoleNames();
        $role = !empty($roleNames) ? $roleNames[0] : null;
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'id',
                    'title',
                    'first_name',
                    'last_name',
                    'email',
                    'phone',
                    'status',
                    'calendly_link'
                ])
            ),
            'role' => $role,
            'job_roles' => JobRoleMappingResource::collection($this->job_roles),
            'country' => $this->country?->only('id', 'short', 'name', 'phone_code'),
            'alternativeEmail' => $this->emails?->pluck('email')->first(),
        ];
    }

    public function getRoleNames()
    {
        // Assuming $this refers to an object that has a role property
        return $this->role ? [$this->role] : [];
    }
}

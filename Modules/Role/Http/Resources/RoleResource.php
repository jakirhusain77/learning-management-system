<?php

namespace Modules\Role\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Permission\Http\Resources\PermissionResource;

class RoleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'deleted_at',
                    'created_by',
                    'updated_by',
                    'pivot',
                    'guard_name'
                ])
            ),
            'permissions' => PermissionResource::collection($this->permissions),
            'users_count' => $this->users?->count(),
            'creator' => $this->creator?->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}

<?php

namespace Modules\Role\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Permission\Entities\Permission;
use Modules\Permission\Http\Resources\PermissionResource;
use Modules\Permission\Http\Resources\PermissionsForRoleResource;

class RoleResource extends JsonResource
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
                    'created_at',
                    'updated_at',
                    'deleted_at',
                    'created_by',
                    'updated_by',
                    'pivot',
                    'guard_name'
                ])
            ),
            'permissions' => PermissionsForRoleResource::customCollection(
                Permission::query()
                    ->whereNull('parent_id')
                    ->get(),
                $this->permissions->pluck('id')
            ),
            'users_count' => $this->users?->count(),
            'creator' => $this->creator?->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}

<?php

namespace Modules\Role\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Permission\Entities\Permission;
use Modules\Permission\Http\Resources\PermissionsForRoleResource;

class RoleCollectionResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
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
            'users_count' => $this->users?->count(),
            'permissions' => PermissionsForRoleResource::customCollection(
                Permission::query()
                    ->whereNull('parent_id')
                    ->get(),
                $this->permissions->pluck('id')
            ),
        ];
    }
}

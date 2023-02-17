<?php

namespace Modules\Role\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Permission\Http\Resources\PermissionsForRoleResource;

class RoleResource extends JsonResource
{
    protected static $parentPermissions;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'deleted_at',
                    'created_by',
                    'updated_by',
                    'permissions',
                    'pivot',
                    'guard_name'
                ])
            ),
            'permissions' => PermissionsForRoleResource::customCollection(
                self::$parentPermissions,
                $this->permissions->pluck('id')
            ),
            'users_count' => $this->users?->count(),
            'creator' => $this->creator?->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }

    /**
     * @param $resource
     * @param $data
     * @return RoleResource
     */
    public static function customMake($resource, $data): RoleResource
    {
        //you can add as many params as you want.
        self::$parentPermissions = $data;
        return parent::make($resource);
    }
}

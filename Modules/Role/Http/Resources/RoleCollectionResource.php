<?php

namespace Modules\Role\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Permission\Http\Resources\PermissionsForRoleResource;

class RoleCollectionResource extends JsonResource
{
    protected static $parentPermissions;

    /**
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
                    'pivot',
                    'guard_name'
                ])
            ),
            'users_count' => $this->users?->count(),
            'permissions' => PermissionsForRoleResource::customCollection(
                self::$parentPermissions,
                $this->permissions->pluck('id')
            )
        ];
    }

    public static function customCollection(
        $resource,
        $data
    ): AnonymousResourceCollection {
        //you can add as many params as you want.
        self::$parentPermissions = $data;
        return parent::collection($resource);
    }
}

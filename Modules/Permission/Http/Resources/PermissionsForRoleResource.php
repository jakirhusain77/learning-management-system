<?php

namespace Modules\Permission\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class PermissionsForRoleResource extends JsonResource
{
    protected static $rolePermissions;

    public static function customCollection(
        $resource,
        $data
    ): AnonymousResourceCollection {
        //you can add as many params as you want.
        self::$rolePermissions = $data;
        return parent::collection($resource);
    }

    //I made custom function that returns collection type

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
                    'pivot',
                    'created_by',
                    'updated_by',
                    'guard_name'
                ])
            ),
            'child' => self::customCollection(
                $this->children,
                self::$rolePermissions
            ),
            'checked' => self::$rolePermissions->contains($this->id)
        ];
    }
}

<?php

namespace Modules\Permission\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use function Clue\StreamFilter\fun;

class PermissionsForRoleResource extends JsonResource
{
    protected static $rolePermissions;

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
                    'children',
                    'updated_by',
                    'guard_name'
                ])
            ),
            'child' => self::customCollection(
                $this->whenLoaded('children'),
                self::$rolePermissions
            ),
            'checked' => self::$rolePermissions->contains($this->id)
        ];
    }

    //I made custom function that returns collection type

    public static function customCollection(
        $resource,
        $data
    ): AnonymousResourceCollection {
        //you can add as many params as you want.
        self::$rolePermissions = $data;
        return parent::collection($resource);
    }
}

<?php

namespace Modules\Permission\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class PermissionForRoleCreationResource extends JsonResource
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
                    'pivot',
                    'created_by',
                    'updated_by',
                    'guard_name'
                ])
            ),
            'child' => self::collection($this->children),
            'checked' => false
        ];
    }
}

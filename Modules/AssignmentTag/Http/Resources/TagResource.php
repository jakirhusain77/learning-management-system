<?php

namespace Modules\AssignmentTag\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class TagResource extends JsonResource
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
                    'pivot',
                    'created_by',
                    'updated_by'
                ])
            ),
            'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}

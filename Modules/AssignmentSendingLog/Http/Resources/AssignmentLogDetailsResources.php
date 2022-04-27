<?php

namespace Modules\AssignmentSendingLog\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class AssignmentLogDetailsResources extends JsonResource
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
                    'created_by',
                    'updated_by',
                    'updated_at',
                ])
            ),
            'creator' => $this->creator->only('id', 'first_name', 'last_name'),
        ];
    }
}

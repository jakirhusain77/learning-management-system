<?php

namespace Modules\InternalNotes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class StudentInternalNotesResource extends JsonResource
{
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
                    'created_by',
                    'updated_by'
                ])
            ),
            'creator' => $this->creator?->only(
                'id',
                'first_name',
                'last_name',
                'email'
            ),
            'updater' => $this->updater?->only(
                'id',
                'first_name',
                'last_name',
                'email'
            )
        ];
    }
}

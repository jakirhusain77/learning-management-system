<?php

namespace Modules\CourseBatch\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class CourseBatchResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'id',
                    'batch_date',
                    'start_date',
                    'date_of_compilation',
                    'status'
                ])
            ),
            'total_enrollment' => $this->enrollments()?->count(),
            'edminlge_batch_name' => $this->edminlgeBatch->first()?->edmingle_batch_name,
            // 'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            // 'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}

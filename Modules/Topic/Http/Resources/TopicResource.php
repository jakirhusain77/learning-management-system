<?php

namespace Modules\Topic\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class TopicResource extends JsonResource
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
                    'title',
                    'id'
                ])
            ),
            'doc_details' => TopicDocDetailsResource::collection(
                $this->docDetail
            ),
            // 'creator' => $this->creator->only('id', 'first_name', 'last_name'),
            // 'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }
}

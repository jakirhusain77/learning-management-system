<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class ActivityLogResource extends JsonResource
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
            'actionName' => Str::title(Str::replace('_', ' ', $this->event)),
            'causedBy' => $this->causer?->full_name,
            'actionedAt' => $this->created_at->format('d M, Y h:i A'),
            'description' => $this->description
        ];
    }
}

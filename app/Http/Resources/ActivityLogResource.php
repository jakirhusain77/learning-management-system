<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class ActivityLogResource extends JsonResource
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
            'actionName' => Str::title(Str::replace('_', ' ', $this->event)),
            'causedBy' => $this->causer?->full_name,
            'actionedAt' => $this->created_at->format('d M, Y h:i A'),
            'description' => $this->description
        ];
    }
}

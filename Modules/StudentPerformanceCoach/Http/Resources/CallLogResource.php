<?php

namespace Modules\StudentPerformanceCoach\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Modules\Student\Entities\Student;

class CallLogResource extends JsonResource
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
            'id' => $this->id,
            'type' => $this->properties
                ? $this->properties['type'] ?? 'reschedule'
                : null,
            'comment' => $this->description,
            'name' => $this->causer?->full_name,
            'bookSlotOn' => $this->properties
                ? $this->properties['bookSlotOn'] ?? null
                : null,
            'dateTime' => date('Y-m-d H:i', strtotime($this->created_at))
        ];
    }
}

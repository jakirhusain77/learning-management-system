<?php

namespace Modules\StudentDashboardManagement\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class StudentActivityResource extends JsonResource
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
            'actionName' => $this->event,
            'actionedAt' => date(
                'Y-m-d G:i:s', 
                strtotime($this->created_at)
            ),
            'description' => $this->description,
        ];
    }
}

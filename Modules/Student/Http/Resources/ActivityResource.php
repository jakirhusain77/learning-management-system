<?php

namespace Modules\Student\Http\Resources;

use App\Models\User;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class ActivityResource extends JsonResource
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
            'causedBy' => User::find($this->causer_id)?->email,
            'actionedAt' => date(
                'Y-m-d G:i:s', 
                strtotime($this->created_at)
            ),
            'description' => $this->description,
        ];
    }
}

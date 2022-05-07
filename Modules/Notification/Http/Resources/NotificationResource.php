<?php

namespace Modules\Notification\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class NotificationResource extends JsonResource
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
                    'updated_at'
                ])
            ),
            'category' => $this->category->only('title'),
            'channel' => $this->channel,
            'course_notification' => $this->course_notification,
            'batch_notification' => $this->batch_notification,
            'package_notification' => $this->package_notification
        ];
    }
}

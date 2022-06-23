<?php

namespace Modules\Notification\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Notification\Http\Controllers\NotificationController;

class CommentResource extends JsonResource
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
                    'created_at',
                    'updated_at',
                ])
            ),
            // 'created_at' => date(
            //     'Y-m-d h:i A', 
            //     strtotime($this->created_at)
            // ),
            // 'comments' => UserResource::collection($this->comment),
            'admin_id' => $this->user?->id,
            'admin_name' => $this->user?->full_name,
            'student_id' => $this->student?->id,
            'student_name' => $this->student?->full_name,
            'sub_comments' => app(NotificationController::class)->getSubComments($this->notification_id, $this->id),            
            'updated_at' => null,
            'user_type' => "admin",
        ];
    }
}

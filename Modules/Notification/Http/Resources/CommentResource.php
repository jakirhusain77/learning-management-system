<?php

namespace Modules\Notification\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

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
            'comments' => UserResource::collection($this->comment),
        ];
    }
}

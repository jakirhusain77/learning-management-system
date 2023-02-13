<?php

namespace Modules\User\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class ActivityResponse extends JsonResource
{
    protected static int $userId;

    public static function customCollection(
        $resource,
        $userId
    ): AnonymousResourceCollection {
        self::$userId = $userId;
        return parent::collection($resource);
    }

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
            'actionName' => Str::title(Str::replace('_', ' ', $this->event)),
            'causedBy' => $this->causer?->full_name,
            'actionedAt' => $this->created_at->format('d M, Y h:i A'),
            'description' => $this->description,
            'actionedByHimself' =>
                $this->causer?->id === self::$userId ? 'Yes' : 'No'
        ];
    }
}

<?php

namespace Modules\Bootcamp\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class BootcampResource extends JsonResource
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
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'books_mapping'
                ])
            ),
            'books' => $this->booksMapping?->map(function ($item) {
                return [
                    'id' => $item['book']['id'],
                    'name' => $item['book']['name'],
                    'delivery_start_date' => $item['delivery_start_date']
                ];
            })
        ];
    }
}

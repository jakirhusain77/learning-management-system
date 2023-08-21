<?php

namespace Modules\BookDeliveryLog\Http\Resources;

use App\Models\User;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class BookDeliveryLogResource extends JsonResource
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
            'status' => $this->getStatus($this),
            'country_code' => $this->student?->countryRelation?->phone_code,
        ];
    }

    public function getStatus($log)
    {
        if($log->is_sent == 1){
            return 'Sent';
        }
        if($log->is_deliverable == 1){
            return 'Deliverable';
        } else{
            return 'Not Deliverable';
        }
    }
}

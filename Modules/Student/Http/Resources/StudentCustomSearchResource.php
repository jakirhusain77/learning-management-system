<?php

namespace Modules\Student\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class StudentCustomSearchResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'full_name',
                    'reg_code'
                ])
            ),
            'name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'pattern' => $this->full_name . '/' . $this->reg_code
        ];
    }
}

<?php

namespace Modules\Enrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class EnrollmentCSVReportResource extends JsonResource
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
                    'file_name'
                ])
            ),
            'created_at' => date("Y-m-d H:i:s", strtotime($this->created_at)),
            'download_link' => $this->file_name,
            'file_name' => substr($this->file_name, strrpos($this->file_name, '/') + 1),
            'user' => $this->user->only('id', 'full_name')
        ];
    }
}

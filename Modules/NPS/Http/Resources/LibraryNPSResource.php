<?php

namespace Modules\NPS\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class LibraryNPSResource extends JsonResource
{

    public function toArray($request)
    {
        return [
            'id' => $this->package_id,
            'name' => $this->package_name,
            'nps' => floor($this->nps),
            'total_students' => $this->total_students,
            'total_responses' => $this->total_responses
        ];
    }

}

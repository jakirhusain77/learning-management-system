<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PackageListForFilterResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->package?->id,
            'name' => $this->package?->name
        ];
    }
}

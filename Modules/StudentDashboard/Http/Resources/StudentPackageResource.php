<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class StudentPackageResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'enrollmentId' => $this->id,
            'packageId' => $this->package?->id,
            'packageName' => $this->package?->name,
            'packageImage' => $this->package?->image_path,
        ];
    }
}

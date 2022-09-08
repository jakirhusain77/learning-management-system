<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentPackagesResource extends JsonResource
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
            'packageId' => $this->package->id,
            'packageName' => $this->package->name,
            'packageImage' => $this->package->image_path,
            'NumberOfCourse' => (int) $this->package->courses_count
        ];
    }
}

<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Enrollment\Entities\Enrollment;

class StudentBootcampsResource extends JsonResource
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
            'bootcampId' => $this->bootcamp_id,
            'bootcampName' => $this->bootcamp_name,
            'bootcampImage' => null,
        ];
    }
}

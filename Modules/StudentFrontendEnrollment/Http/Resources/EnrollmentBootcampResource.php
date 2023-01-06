<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Enrollment\Entities\Enrollment;

class EnrollmentBootcampResource extends JsonResource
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
            'bootcampId' => $this->bootcamp_id,
            'bootcampName' => $this->bootcamp_name,
            'bootcampImage' => null,
            'NumberOfCourse' => Enrollment::query()
                ->where('bootcamp_id', $this->bootcamp_id)
                ->where('student_id', $this->student_id)
                ->where('status', Enrollment::ACTIVE)
                ->count()
        ];
    }
}

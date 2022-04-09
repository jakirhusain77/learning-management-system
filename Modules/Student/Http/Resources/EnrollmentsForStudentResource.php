<?php

namespace Modules\Student\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class EnrollmentsForStudentResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'name' => $this->package?->name,
            'courses' => $this->package?->courses->map(function ($course) {
                return $course->course->only('course_name');
            })
        ];
    }
}

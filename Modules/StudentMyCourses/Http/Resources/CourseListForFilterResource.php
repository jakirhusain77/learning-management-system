<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseListForFilterResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->course?->id,
            'name' => $this->course?->course_name
        ];
    }
}

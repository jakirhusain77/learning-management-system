<?php

namespace Modules\LawSikho\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BootcampWrittenCourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'course_id' => $this->id,
            'course_name' => $this->course_name
        ];
    }
}

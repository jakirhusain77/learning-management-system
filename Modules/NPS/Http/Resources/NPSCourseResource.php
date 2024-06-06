<?php

namespace Modules\NPS\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class NPSCourseResource extends JsonResource
{

    public function toArray($request)
    {
            return [
                'id' => $this->course_id,
                'name' => $this->course_name,
                'nps' => floor($this->nps),
                'total_students' => $this->total_students,
                'total_responses' => $this->total_responses
            ];
    }

}

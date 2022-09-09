<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Result\Http\Resources\ResultExerciseScoresResource;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;

class CourseListForFilterResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->course?->id,
            'name' => $this->course?->course_name
        ];
    }


}

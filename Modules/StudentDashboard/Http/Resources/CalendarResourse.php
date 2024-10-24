<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;
use Modules\StudentDashboard\Http\Traits\StudentLmsTrait;


class CalendarResourse extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    use StudentLmsTrait;
    public function toArray($request)
    {
        return [
            'attendance_id' => $this[0],
            'class_date' => $this->getDates($this[1]),
            'course_name' => $this[2],
            'start' => \Carbon\Carbon::parse($this->getDates($this[1]).'T'.$this->getTime($this[3]))->toIso8601String(),
            'end' => \Carbon\Carbon::parse($this->getDates($this[1]).'T'.$this->getTime($this[4]))->toIso8601String(),
            'constant_value_1' => $this[5],
            'constant_value_2' => $this[6],
            'signin_status' => $this[7],
            'signin_time' => $this[8],
            'class_id' => $this[9],
            'title' => $this[10],
            'tutor_id' => $this[11],
            'organization_id' => $this[12],
            'tutor_name' => $this[13],
            'master_batch_id' => $this[14],
            'master_batch_name' => $this[15],
            'individual_batch_attendance' => $this[16],
            'is_live' => $this[17],
            'topics_taught' => $this[18],
            'topics_taught_ids' => $this[19],
            'class_type' => $this[20],
            'external_class_link' => $this[21],
            'homework' => $this[22],
        ];
    }

    // public function getDate($timeStamp)
    // {
    //   return date("d M Y", $timeStamp);
    // }

}

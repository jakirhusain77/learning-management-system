<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class DropDownCourseResourse extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'created_by',
                    'updated_by',
                    "enrollment_code",
                    "course_id",
                    "batch_id",
                    "status",
                    "bootcamp_id",
                    "bootcamp_name",
                    "course_activated",
                    "enrollment_code_created_at",
                    "course_expiry_date",
                    "course_plan_type_id",
                    "student_id",
                    "package_id",
                    "is_certified",
                    "certified_by",
                    "reference_package",
                    "certified_datetime",
                    "certificate_file",
                    "passing_criteria",
                    "is_passing_condition_added",
                    "request_for_certificate",
                    "current_percent",
                    "subjective_passing_percent",
                    "written_passing_percent",
                    "completed",
                    "completed_at",
                    "mcq_completed",
                    "mcq_score",
                    "deleted_at"
                ])
            ),

            'course' => $this->courseDetails($this->course,$this->batch)
        
        ];
    }

    private function courseDetails($course,$batch){
        return $course->course_name . "(".$batch->batch_date.")";
    }

}

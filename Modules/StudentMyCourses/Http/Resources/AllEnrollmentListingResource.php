<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Assignment\Entities\Assignment;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;

class AllEnrollmentListingResource extends JsonResource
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
                    'created_at',
                    'updated_at',
                    'deleted_at',
                    'created_by',
                    'updated_by'
                ])
            ),
            'course' => $this->course->only('id', 'course_name'),
            'batch' => $this->batch?->only('id', 'batch_date'),
            'exercises_details' =>app(StudentMyCoursesController::class)->exerciseCalculation($this->id),
        ];
    }
}

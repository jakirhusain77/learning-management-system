<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;

class PackageCourseCountResource extends JsonResource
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
                    "id",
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
            'package_name' => $this->package->name,
            'package_img' => $this->package->image_path ? $this->package->image_path :"http://lsap.lawsikho.in/assets/images/course-image.jpg",
            'course_count' => $this->package->courses->count(),            
        ];
    }
}

<?php

namespace Modules\StudentMyCourses\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Assignment\Http\Resources\AssignmentResource;
use Modules\Result\Http\Resources\ResultExerciseScoresResource;
use Modules\StudentMyCourses\Http\Controllers\StudentMyCoursesController;

class GetCourseByIdResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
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
                    "created_by", 
                    "updated_by", 
                    "deleted_at", 
                ])
            ),
            'batch_id' => $this->batch_id,
            'batch_name' => $this->batch?->batch_date,
            'course_id' => $this->course_id,
            'course_name' => $this->course->course_name,
            'enrollment_code' => $this->enrollment_code,
            'given_assignment' => $this->getTotalAssignment($this->id,'given_assignment'),
            'submit_assignment' => $this->getTotalAssignment($this->id,'submit_assignment'),
            'submit_percentage' => $this->getTotalAssignment($this->id,'submit_percentage'),
            'total_submitted_weekly_assignment' => $this->getTotalAssignment($this->id,'total_submitted_weekly_assignment'),
            'total_submitted_writing_assignment' => $this->getTotalAssignment($this->id,'total_submitted_writing_assignment'),
            'total_weekly_assignment' => $this->getTotalAssignment($this->id,'total_weekly_assignment'),
            'total_writing_assignment' => $this->getTotalAssignment($this->id,'total_writing_assignment'),
           
        ];
    }

    private function getTotalAssignment($id,$var){
        $data = app(StudentMyCoursesController::class)->exerciseCalculation($id);
        
        if($var == 'given_assignment'){
            return $data['given_assignment'];
        }

        if($var == 'submit_assignment'){
            return $data['submit_assignment'];
        }

        if($var == 'submit_percentage'){
            return $data['submit_percentage'];
        }

        if($var == 'total_submitted_weekly_assignment'){
            return $data['total_submitted_weekly_assignment'];
        }

        if($var == 'total_submitted_writing_assignment'){
            return $data['total_submitted_writing_assignment'];
        }

        if($var == 'total_weekly_assignment'){
            return $data['total_weekly_assignment'];
        }

        if($var == 'total_writing_assignment'){
            return $data['total_writing_assignment'];
        }


    }
}
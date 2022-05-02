<?php

namespace Modules\CourseCompletionMaster\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
class MarksCalculationResultsResource extends JsonResource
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
                    'deleted_at',
                    'created_by',
                    'updated_by',
                    'enrollment_code',
                    'course_id',
                    'batch_id',
                    'status',
                    'bootcamp_id',
                    'course_activated',
                    'enrollment_code_created_at',
                    'course_expiry_date',
                    'course_plan_type_id',
                    'student_id',
                    'package_id',
                    'is_certified',
                    'certified_by',
                    'reference_package',
                    'certified_datetime',
                    'certificate_file',
                    'passing_criteria',
                    'is_passing_condition_added',
                    'request_for_certificate',
                    'subjective_passing_percent',
                    'written_passing_percent',
                    'completed',
                    'completed_at',
                    'mcq_completed',
                    'mcq_score',
                    'current_percent'
                ])
            ),
            'student' => $this->student->only(
                'id',
                'full_name',
                'email',
                'phone'
            ),
            'results'=>$this->studentAssignments
        ];
    }

}

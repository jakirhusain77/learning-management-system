<?php

namespace Modules\StudentDashboardManagement\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\AssignmentTag\Http\Resources\TagResource;
use Modules\StudentDashboardManagement\Http\Traits\StudentDashboardManagementTrait;

class StudentDashboardResource extends JsonResource
{
    use StudentDashboardManagementTrait;
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
                'id' => $this->students->id,
                'full_name' => $this->students?->full_name,
                'email' => $this->students?->email,
                'phone' => $this->students?->phone,
                'reg_code' => $this->students->reg_code,
                'current' => $this->getCurrentParentStep($this->max_step_id, $this->status),
                ''.$this->getType($this->subject_type).'' => [
                    'id' => $this->subject?->id,
                    'name' => $this->getType($this->subject_type) == 'Course' ? $this->subject?->course_name : $this->subject?->name,
                ],
                'type' => strtolower($this->getType($this->subject_type)),
                'subStepName' => $this->getCurrentParentStep($this->max_step_id, $this->status),
                // 'accept' => $this->getMappedSteps($this->student_id, $this->subject_id, 1),
                // 'reject' => $this->getMappedSteps($this->student_id, $this->subject_id, 0),
        ];
    }

    private function getType($subjectType)
    {
        $string = $subjectType;
        $lastBackslashPosition = strrpos($string, '\\');
        $lastWord = substr($string, $lastBackslashPosition + 1);

        return  $lastWord; 
    }

}
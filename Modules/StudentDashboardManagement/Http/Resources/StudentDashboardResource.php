<?php

namespace Modules\StudentDashboardManagement\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\AssignmentTag\Http\Resources\TagResource;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;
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
        $enrollment = $this->getEnrollment();
        $currentStepAndStatus = $this->getCurrentStepAndStatus();

        $currentParentAndSubStep = $this->getCurrentSubStepName($this->enrollment?->dashboard_journey_steps, $this->students->id, $this->subject_id, $this->subject_type);


        return [
            
                'id' => $this->students->id,
                'full_name' => $this->students?->full_name,
                'email' => $this->students?->email,
                'phone' => $this->students?->phone,
                'reg_code' => $this->students?->reg_code,
                'current' => $currentParentAndSubStep['parentStepSequenceId'] ?? null,
                // 'current' => $this->getCurrentSequenceId($this->students->id, $this->subject_type, $this->subject_id) == 0 ? 1 : $this->getCurrentSequenceId($this->students->id, $this->subject_type, $this->subject_id),
                // 'current' => $this->enrollment?->dashboard_journey_steps ? $this->getCurrentParentStep($this->enrollment?->dashboard_journey_steps, $currentStepAndStatus['lastStepId'], $currentStepAndStatus['lastStepStatus']) : 0,
            
                ''.$this->getType($this->subject_type).'' => [
                    'id' => $this->subject?->id,
                    'name' => $this->getType($this->subject_type) == 'Course' ? $this->subject?->course_name : $this->subject?->name,
                ],
                'type' => strtolower($this->getType($this->subject_type)),
                // 'subStepName' => $this->enrollment?->dashboard_journey_steps ?  $this->getSubStepName($this->enrollment?->dashboard_journey_steps, $currentStepAndStatus['lastStepId'], $currentStepAndStatus['lastStepStatus']) : null,
                // 'subStepName' => $this->enrollment?->dashboard_journey_steps ?  $this->getCurrentSubStepName($this->enrollment?->dashboard_journey_steps, $this->students->id, $this->subject_id, $this->subject_type) : null,
                'subStepName' => $currentParentAndSubStep['subStepTitle'] ?? null,

                'enrollmentId' => $this->enrollment ? $this->enrollment->id : null,
                'batch' => $this->enrollment ? $this->enrollment?->batch?->batch_date : null,
                'status' => $this->enrollment ? $this->enrollment->status : null,
               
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
    
    /**
     * This method is used to get current enrollment of students
     */
    private function getEnrollment()
    {
        $type = $this->getType($this->subject_type);

        return $this->students->enrollments()
            ->with('batch')
            ->when($type == 'Course', function ($query) {
                return $query->where('course_id', $this->subject?->id)
                            ->where('type', 1);
            })
            ->when($type == 'Bootcamp', function ($query) {
                return $query->where('bootcamp_id', $this->subject?->id)
                            ->where('type', 3);
            })
            ->when($type == 'Package', function ($query) {
                return $query->where('package_id', $this->subject?->id)
                            ->where('type', 2);
            })
            ->orderBy('id','DESC')
            ->first();
    }


    /**
     * This method is used to get perticular students current completed step and status 
     */
    private function getCurrentStepAndStatus()
    {
        $stepExistInMapping = StudentDashboardJourneyStepsMapping::where('student_id', $this->students?->id)
        ->where('subject_id', $this->subject?->id)
        ->where('subject_type', $this->subject_type)
        ->get();

        $lastStep = $stepExistInMapping->where('status', 1)->last();
        if(!$lastStep){
            $lastStep = $stepExistInMapping->first();
        }
        $lastStepId = $lastStep->step_id;
        $lastStepStatus = $lastStep->status;

        return [
            'lastStepId' => $lastStepId,
            'lastStepStatus' => $lastStepStatus
        ];
    
    }



}
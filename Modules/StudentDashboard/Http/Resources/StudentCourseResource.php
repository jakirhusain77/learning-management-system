<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentDashboard\Http\Traits\StudentDashboardTrait;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;
use Modules\StudentDashboardManagement\Http\Traits\StudentDashboardManagementTrait;

class StudentCourseResource extends JsonResource
{
    use StudentDashboardManagementTrait;
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'enrollmentId' => $this->id,
            'id' => $this->course_id,
            'name' => $this->course?->course_name,
            'steps' => $this->getPercenteage(),
        ];
    }

    private function getPercenteage()
    {
        if ($this->dashboard_journey_steps !== null) {
            // $decodeData = json_decode($this->dashboard_journey_steps);
            // return $this->calculateTotalParentSteps($decodeData);
            // $subjectType = $this->getSubjectType('course');
            return $this->getSubmittedSteps($this->dashboard_journey_steps, $this->course_id, $this->student_id, 'course');

            
        }
        
    }

    public function getSubmittedSteps($studentJourneySteps, $subjectId, $studentId, $type)
    {   
        $decodeData = json_decode($studentJourneySteps);
        // $total = $this->calculateTotalParentSteps($decodeData);

        $total = $this->calcualteTotalSubSteps($decodeData);

        $subStepsArray = $this->filterSubSteps($decodeData);
        
        $subjectType = $this->getSubjectType($type);


        $stepExistInMapping = StudentDashboardJourneyStepsMapping::where('student_id', $studentId)
        ->where('subject_id', $subjectId)
        ->where('subject_type', $subjectType)
        ->get();
        $current = 0;
        $percentage = 0;
        // return $stepExistInMapping;
        if(!$stepExistInMapping->isEmpty()){

        $lastStep = $stepExistInMapping->where('status', 1)->last();
        if(!$lastStep){
            $lastStep = $stepExistInMapping->first();
        }
        $lastStepId = $lastStep->step_id;
        $lastStepStatus = $lastStep->status;
    
        if($lastStepStatus == 1){
            $step = 0;
            $i = 1;
            foreach($subStepsArray as $subStep){
                if($subStep->id == $lastStepId){
                    $step = $i;
                    break;
                }
                $i = $i+1;
            }
            $percentage = ($step / $total) * 100;
        }else{
            $percentage = 0;
        }

        // $current = $this->getCurrentParentStep($studentJourneySteps, $lastStepId, $lastStepStatus);
        // dd($current);
        // $current = $current-1;  
        // if(gettype($current) == 'string'){
        //     $current = $current;
        //     $percentage = 100;

        // }else{
        // $current = $current-1;   
        // if($current > 0){
        // $percentage = ($current / $total) * 100;
        // }else{
        //     $percentage = 0;
        // }
        // }
        }

        return [
            // 'completed' => $current,
            'percentage' => $percentage,
        ];
    }



}

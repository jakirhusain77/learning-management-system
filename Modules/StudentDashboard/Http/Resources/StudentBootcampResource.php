<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentDashboard\Http\Traits\StudentDashboardTrait;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;
use Modules\StudentDashboardManagement\Http\Traits\StudentDashboardManagementTrait;

class StudentBootcampResource extends JsonResource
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
            'id' => $this->bootcamp_id,
            'name' => $this->bootcamp_name,
            'steps' => $this->getPercenteage(),

        ];
    }

    private function getPercenteage()
    {
        if ($this->dashboard_journey_steps !== null) {
            return $this->getSubmittedSteps($this->dashboard_journey_steps, $this->bootcamp_id, $this->student_id, 'bootcamp');

            
        }
        
    }

    public function getSubmittedSteps($studentJourneySteps, $subjectId, $studentId, $type)
    {   
        $decodeData = json_decode($studentJourneySteps);

        // $total = $this->calculateTotalParentSteps($decodeData);

        $totalSteps = $this->calcualteTotalSubSteps($decodeData);

        $total = $totalSteps['totalSubSteps'];
        $hideSteps = $totalSteps['hideSteps'];

        $subStepsArray = $this->filterSubSteps($decodeData);
        
        $subjectType = $this->getSubjectType($type);

        $completedStepsExistInMapping = StudentDashboardJourneyStepsMapping::where('student_id', $studentId)
        ->where('subject_id', $subjectId)
        ->where('subject_type', $subjectType)
        ->where('status', 1)
        ->whereNotIn('step_id', $hideSteps)
        ->get();

        $step = $completedStepsExistInMapping->count();

        $current = 0;
        $percentage = 0;
        // return $stepExistInMapping;
         if(!$completedStepsExistInMapping->isEmpty()){
            if ($total > 0) {
                $percentage = ($step / $total) * 100;
            } else {
                $percentage = 0;
            }
        }
        if($percentage > 100){
            $percentage = 100;
        }
        $percentage = round($percentage, 0);

        return [
            // 'completed' => $current,
            'percentage' => $percentage,
        ];
    }
}

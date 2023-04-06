<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\Enrollment\Entities\Enrollment;

class PerformanceCoachAllocationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'email' => $this->email,
            'stuReg' => $this->reg_code,
            'phone' => $this->phone,
            'perfomance_coaching_status' => $this->phone,
            'request_for_pausing' =>$this->getPauseResult(
                $this->id
            ),
               
            'enrollFormFill' => $this->enrollment_form_filled(
                $this->enrollment_form_filled_at
            ),
            'reportedIssueDetails' => $this->performanceCoachReport?->comment,
            'allocatedPc' => $this->getPerformanceCoach($this->id),
            'batchMigrate' =>
                $this->enrollments
                    ->where('status', Enrollment::ACTIVE)
                    ->where('is_batch_migrated', Enrollment::BATCH_MIGRATED)
                    ->count() > 0
                    ? 'Y'
                    : 'N',
            'batchStatus' =>
                $this->enrollments->whereNotNull('batch_id')->count() > 0
                    ? 'Y'
                    : 'N',
            'course' => $this->enrollments
                ->whereNull('bootcamp_id')
                ->whereNull('bootcamp_name')
                ->whereNull('package_id')
                ->map(function ($enrollment) {
                    return [
                        'course' => $enrollment->course->course_name,
                        'batch' => $enrollment?->batch?->batch_date,
                        'enrollDate' => $enrollment->enrollment_code_created_at,
                        'batchAssignedBy' => $enrollment->batchAssigner?->only([
                            'id',
                            'first_name',
                            'last_name'
                        ]),
                        'status' => $enrollment->status
                    ];
                })
                ->values()
                ->all(),
            'bootcamp' => $this->enrollments
                ->whereNotNull('bootcamp_id')
                ->unique('bootcamp_id')
                ->map(function ($item) {
                    return [
                        'bootcamp' => $item['bootcamp_name'],
                        'status' => $item['status']
                    ];
                })
                ->values()
                ->all(),
            'library' => $this->enrollments
                ->whereNotNull('package_id')
                ->unique('package_id')
                ->map(function ($item) {
                    return [
                        'libName' => $item['package']['name']
                    ];
                })
                ->values()
                ->all()
        ];
    }

    protected function getPerformanceCoach($student_id)
    {
        $pc = PerformanceCoachStudents::where('student_id', $student_id)
            ->where('status', PerformanceCoachStudents::ACTIVE)
            ->first();
        if ($pc) {
            return $pc->user->full_name;
        }
    }

    protected function getPauseResult($student_id)
    {
        $latest = PerformanceCoachStartAndPause::where('student_id',$student_id)->orderBy('created_at', 'DESC')->first();
        
        if ($latest) {
            
                    if ($latest->status == PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE) {
                        return "Pause Request";
                    } elseif($latest->status == PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN){
                        return "Paused";
                    }elseif($latest->status == PerformanceCoachStartAndPause::REQUEST_FOR_RESUME){
                        return "Resume Request";
                    }elseif($latest->status == PerformanceCoachStartAndPause::REQUEST_FOR_RESUME){
                        return "Resume Request";
                    }else{
                        return "";
                    }
                }
        // $pc = PerformanceCoachStartAndPause::select('status')->where('id',$student_id)->get();
        // return $pc;
    }

    /**
     * @param $enrollment_form_filled
     * @return string
     */
    protected function enrollment_form_filled($enrollment_form_filled): string
    {
        if (!is_null($enrollment_form_filled)) {
            return 'Y';
        }

        return 'N';
    }
}

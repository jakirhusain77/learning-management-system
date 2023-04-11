<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;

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
            'performance_coaching_status' => $this->getPauseResult(
                $this->performanceCoachStartAndPause
            ),
            'enrollFormFill' => $this->enrollment_form_filled(
                $this->enrollment_form_filled_at
            ),
            'reportedIssueDetails' => $this->performanceCoachReport?->comment,
            'allocatedPcStatus'=>$this->getPerformanceCoachStatus($this->id),
            'allocatedPc' => $this->getPerformanceCoach($this->id),
            'allocatedPcId'=> $this->getPerformanceCoachId($this->id),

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

    protected function getPauseResult(
        Collection $performanceCoachStartAndPauseRequests
    ): string {
        // sort the $performanceCoachStartAndPauseRequests collection by id desc
        $latest = $performanceCoachStartAndPauseRequests
            ->sortByDesc('id')
            ->first();

        if (!$latest) {
            return 'NA';
        }

        if (
            $latest->status == PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE
        ) {
            return 'request_for_pause';
        } elseif (
            $latest->status ==
            PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN
        ) {
            return 'Paused';
        } elseif (
            $latest->status == PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
        ) {
            return 'request_for_resume';
        }
        return 'NA';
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

    protected function getPerformanceCoach($student_id)
    {
        $pc = PerformanceCoachStudents::where('student_id', $student_id)
            ->where('status', PerformanceCoachStudents::ACTIVE)
            ->first();
        if ($pc) {
            return $pc->user->full_name;
        }

    }

    protected function getPerformanceCoachId($student_id)
    {
        $pc_id = PerformanceCoachStudents::where('student_id', $student_id)
            ->first();
        if ($pc_id) {
            return $pc_id->user->id;
        }
    }

    protected function getPerformanceCoachStatus($student_id)
    {
        $pc_status = PerformanceCoachStudents::where('student_id', $student_id)
            ->first();
        if (!$pc_status) {
            return 'NA';
        }

        if(
            $pc_status->user->status == PerformanceCoachStudents::ACTIVE
        ) {
            return 'Active';
        }
        return 'Deactive';
    }

}

<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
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

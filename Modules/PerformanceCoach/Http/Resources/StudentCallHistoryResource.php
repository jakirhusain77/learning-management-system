<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;

class StudentCallHistoryResource extends JsonResource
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
            'pcName' => $this->performanceCoach->full_name,
            'name' => $this->student->full_name,
            'email' => $this->student->email,
            'phone' => $this->student->phone,
            'scheduleStartDate' => $this->due_on,
            'scheduleEndDate' => $this->overdue_on,
            'callInitAt' => $this->call_initiated_on,
            'callDuration' => $this->call_duration,
            'recordingUrl' => $this->callOutcome?->link,
            'callCategory' => $this->category?->name,
            'callOutcome' => $this->callOutcome?->outcome,
            'reportReason' => $this->callOutcome?->issue_reason,
            'reportComment' => $this->callOutcome?->issue_comment,
            'oldPc' => $this->is_old_pc,
            'callType' =>
                $this->type === PerformanceCoachCallSchedule::TYPE_WEEKLY
                    ? 'Weekly'
                    : 'Monthly',
            'callSuspended' => $this->suspended_category?->name,
            'course' => $this->student->enrollments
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
            'bootcamp' => $this->student->enrollments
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
            'library' => $this->student->enrollments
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
}

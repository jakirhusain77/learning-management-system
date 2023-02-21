<?php

namespace Modules\StudentPerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;

class StudentCallHistoryResourcePC extends JsonResource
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
            'pcEmail' => $this->performanceCoach->email,
            'scheduleStartDate' => $this->due_on,
            'scheduleEndDate' => $this->overdue_on,
            'callInitAt' => $this->call_initiated_on,
            'callDuration' => $this->call_duration,
            'recordingUrl' => $this->callOutcome?->link,
            'callCategory' => $this->category?->name,
            'callSuspended' => $this->suspended_category?->name,
            'callOutcome' => $this->callOutcome?->outcome,
            'oldPc' => $this->is_old_pc,
            'callType' =>
                $this->type === PerformanceCoachCallSchedule::TYPE_WEEKLY
                    ? 'Weekly'
                    : 'Monthly',
            'reportReason' => $this->issue_reason,
            'reportComment' => $this->issue_comment,
            'allowCsat' => $this->checkCSATAvailability([
                'csat_count' => $this->csat_count,
                'call_initiated_on' => $this->call_initiated_on,
                'overdue_on' => $this->overdue_on
            ]),
            'allowReport' => $this->checkReportAvailability([
                'reason' => $this->issue_reason,
                'call_initiated_on' => $this->call_initiated_on,
                'overdue_on' => $this->overdue_on
            ])
        ];
    }

    private function checkCSATAvailability(array $data): string
    {
        if (
            !is_null($data['call_initiated_on']) &&
            Carbon::make($data['overdue_on'])->greaterThanOrEqualTo(
                Carbon::make($data['call_initiated_on'])
            ) &&
            $data['csat_count'] <= 0
        ) {
            return 'Y';
        } elseif (
            !is_null($data['call_initiated_on']) &&
            !is_null($data['overdue_on']) &&
            Carbon::make($data['overdue_on'])->lessThan(
                Carbon::make($data['call_initiated_on'])
            ) &&
            $data['csat_count'] <= 0
        ) {
            return 'Y';
        }
        return 'N';
    }

    private function checkReportAvailability(array $data): string
    {
        // if (
        //     is_null($data['call_initiated_on']) &&
        //     Carbon::make($data['overdue_on'])->lessThan(today()) &&
        //     is_null($data['reason'])
        // ) {
        //     return 'Y';
        // }
        if (
            (is_null($data['call_initiated_on']) &&
            Carbon::make($data['overdue_on'])->lessThan(today()) &&
            is_null($data['reason'])) || (
                !is_null($data['call_initiated_on']) && 
                is_null($data['reason']) && 
                Carbon::make($data['overdue_on'])->lessThan(Carbon::make($data['call_initiated_on']))
            )
        ) {
            return 'Y';
        }
        return 'N';
    }
}

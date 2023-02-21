<?php

namespace Modules\StudentPerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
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
            'reportReason' => $this->callOutcome?->feedback_rate,
            'reportComment' => $this->callOutcome?->feedback_description,
            'allowCsat' => $this->csat_count > 0 ? 'N' : 'Y',
            'allowReport' => $this->callOutcome?->feedback_rate ? 'Y' : 'N'
        ];
    }
}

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
            'callOutcome' => $this->callOutcome?->outcome,
            'oldPc' => $this->is_old_pc,
            'callType' =>
                $this->type === PerformanceCoachCallSchedule::TYPE_WEEKLY
                    ? 'Weekly'
                    : 'Monthly',
            'callFeedbackRate' => $this->callOutcome?->feedback_rate,
            'callFeedbackDesc' => $this->callOutcome?->feedback_description,
            'allowShareFeedback' => $this->callOutcome?->feedback_rate ? 'Y' : 'N'
        ];
    }
}

<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;

class CallScheduleAllocationResource extends JsonResource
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
            'stuId' => $this->student->id,
            'name' => $this->student->full_name,
            'email' => $this->student->email,
            'phone' => $this->student->phone,
            'performance_coaching_status' => $this->getPauseResult(
                $this->student->performanceCoachStartAndPause
            ),
            'scheduleStartDate' => $this->due_on,
            'scheduleEndDate' => $this->booked_call ?? $this->overdue_on,
            'callInitAt' => $this->call_initiated_on,
            'callDuration' => $this->getCallDuration($this->call_duration),
            'recordingUrl' => $this->callOutcome?->link,
            'callCategory' => $this->category?->name,
            'callOutcome' => $this->callOutcome?->outcome,
            'reportReason' => $this->issue_reason,
            'reportComment' => $this->issue_comment,
            'isScheduleUpdated' => $this->getIfUpdated(
                $this->total_slot,
                $this->range_id
            ),
            'isScheduleEditable' => $this->getIfEditable($this),
            'isConflict' => $this->getIfConflicted(
                $this->overdue_on,
                $this->slots->pluck(['id'])->toArray(),
                $this->performance_coach_id
            ),
            'callUpdatedBy' => $this->getUpdatedByEnum(),
            'CallUpdateUserDetails' => $this->getCallUpdater(),
            'isCallUpdateble' => $this->is_update_able,
            'bookingDate' => !is_null($this->booked_call)
                ? $this->overdue_on
                : $this->booked_call,
            'bookingTime' => getBookingTime($this->slots, $this->range),
            'inPauseStatus' =>
                $this->student->performanceCoachStartAndPause
                    ?->sortByDesc('id')
                    ?->first()?->status ==
                    PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN ||
                $this->student->performanceCoachStartAndPause
                    ?->sortByDesc('id')
                    ?->first()?->status ==
                    PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
                    ? 'Y'
                    : 'N',
            'callType' =>
                $this->type === PerformanceCoachCallSchedule::TYPE_WEEKLY
                    ? 'Weekly'
                    : 'Booked',
            'callTypes' => $this->getTheCallType(),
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

    private function getIfEditable($pc_call_schedule): string
    {
        $editable = $this->student->performanceCoachCalls
            ->where('id', $pc_call_schedule->id)
            ->whereNull('call_initiated_on')
            ->where('overdue_on', '>=', today()->format('Y-m-d'))
            ->count();
        if ($editable > 0) {
            return 'Y';
        }
        return 'N';
    }

    private function getIfConflicted($overdue_on, array $slots, $pc_id): string
    {   
        if (!is_null($overdue_on) && !is_null($slots)) {
            $block_slots = PerformanceCoachBlockSlot::query()
                ->where('performance_coach_id', $pc_id)
                ->whereRaw('? BETWEEN start_date AND end_date', [$overdue_on])
                ->get();
            if ($block_slots->count() > 0) {
                foreach ($block_slots as $value) {
                    if (in_array($value->slot_id, $slots)) {
                        return 'Y';
                    }
                }
            }
        }
        return 'N';
    }

    private function getCallDuration($getCallDuration)
    {
        if (!is_null($getCallDuration)) {
            $time =
                floor($getCallDuration / 60) .
                ':' .
                ($getCallDuration - floor($getCallDuration / 60) * 60);
            $explode = explode(':', $time);
            return $explode[0] . 'hr ' . $explode[1] . 'min';
        }
        return null;
    }

    private function getIfUpdated(int $slotsCount, mixed $rangeId): string
    {
        if ($slotsCount > 0) {
            return 'Y';
        } elseif (!is_null($rangeId)) {
            return 'Y';
        }
        return 'N';
    }

    /**
     * @return string|null
     */
    private function getUpdatedByEnum(): ?string
    {
        if (is_null($this->slot_updated_by)) {
            return null;
        }
        if ($this->slot_updated_by == PerformanceCoachCallSchedule::STUDENT) {
            return 'Student';
        }
        return 'PC';
    }

    protected function getCallUpdater(): ?array
    {
        if (is_null($this->slot_updated_by)) {
            return null;
        }

        if ($this->slot_updated_by == PerformanceCoachCallSchedule::STUDENT) {
            return [
                'id' => $this->student?->id,
                'name' => $this->student?->full_name,
                'email' => $this->student?->email
            ];
        }

        return [
            'id' => $this->performanceCoach?->id,
            'name' => $this->performanceCoach?->full_name,
            'email' => $this->performanceCoach?->email
        ];
    }

    protected function getPauseResult(
        Collection $performanceCoachStartAndPauseRequests
    ): string {
        // sort the $performanceCoachStartAndPauseRequests collection by id desc
        $latestRequest = $performanceCoachStartAndPauseRequests
            ->sortByDesc('id')
            ->first();

        if (!$latestRequest) {
            return 'NA';
        }

        if (
            $latestRequest->status ==
            PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE
        ) {
            return 'request_for_pause';
        } elseif (
            $latestRequest->status ==
            PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN
        ) {
            return 'Paused';
        } elseif (
            $latestRequest->status ==
            PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
        ) {
            return 'request_for_resume';
        }
        return 'NA';
    }

    private function getTheCallType(): string
    {
        if (
            is_null($this->call_initiated_on) &&
            Carbon::make($this->overdue_on)->greaterThanOrEqualTo(today())
        ) {
            return 'upcoming';
        } elseif (
            !is_null($this->call_initiated_on) &&
            Carbon::make($this->overdue_on)->greaterThanOrEqualTo(
                Carbon::make($this->call_initiated_on)
            )
        ) {
            return 'onSchedule';
        } elseif (
            is_null($this->call_initiated_on) &&
            Carbon::make($this->overdue_on)->lessThan(today())
        ) {
            return 'missed';
        }

        return 'slipped';
    }
}

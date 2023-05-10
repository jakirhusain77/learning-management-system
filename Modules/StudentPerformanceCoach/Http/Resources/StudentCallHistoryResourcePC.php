<?php

namespace Modules\StudentPerformanceCoach\Http\Resources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;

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
            'pcName' => $this->performanceCoach?->full_name,
            'pcEmail' => $this->performanceCoach->email,
            'scheduleStartDate' => $this->due_on,
            'scheduleEndDate' => $this->booked_call ?? $this->overdue_on,
            'callInitAt' => $this->call_initiated_on,
            'callDuration' => $this->getCallDuration($this->call_duration),
            'recordingUrl' => $this->callOutcome?->link,
            'callCategory' => $this->category?->name,
            'callSuspended' => $this->suspended_category?->name,
            'callOutcome' => $this->callOutcome?->outcome,
            'oldPc' => $this->is_old_pc,
            'inPauseStatus' => $this->getPerformanceCoachingStatus(
                $request->studentPerformanceCoachStartAndPause,
                $this->is_old_pc
            ),
            'callType' =>
                $this->type === PerformanceCoachCallSchedule::TYPE_WEEKLY
                    ? 'Weekly'
                    : 'Booked',
            'callTypes' => $this->getTheCallType(),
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
            ]),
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
            'bookingDate' => !is_null($this->booked_call)
                ? $this->overdue_on
                : $this->booked_call,
            'bookingTime' => getBookingTime($this->slots, $this->range)
        ];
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
        if (
            is_null($data['call_initiated_on']) &&
            Carbon::make($data['overdue_on'])->lessThan(today()) &&
            is_null($data['reason'])
        ) {
            return 'Y';
        }
        return 'N';
    }

    private function getIfEditable($pc_call_schedule): string
    {
        $editable = PerformanceCoachCallSchedule::query()
            ->where(function (Builder $builder) use ($pc_call_schedule) {
                $builder
                    ->where('id', $pc_call_schedule->id)
                    ->whereNull('call_initiated_on')
                    ->where('overdue_on', '>=', today()->format('Y-m-d'))
                    ->whereDoesntHave('slots')
                    ->whereNull('range_id');
            })
            ->count();
        if ($editable > 0) {
            return 'Y';
        }
        $editable = PerformanceCoachCallSchedule::query()
            ->where(function (Builder $builder) use ($pc_call_schedule) {
                $builder
                    ->where('id', $pc_call_schedule->id)
                    ->whereNull('call_initiated_on')
                    ->where('overdue_on', '>=', today()->format('Y-m-d'))
                    ->whereHas('slots');
            })
            ->orWhere(function (Builder $builder) use ($pc_call_schedule) {
                $builder
                    ->where('id', $pc_call_schedule->id)
                    ->whereNull('call_initiated_on')
                    ->where('overdue_on', '>=', today()->format('Y-m-d'))
                    ->whereNotNull('range_id');
            })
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

    private function getIfUpdated(int $slotsCount, mixed $rangeId): string
    {
        if ($slotsCount > 0) {
            return 'Y';
        } elseif (!is_null($rangeId)) {
            return 'Y';
        }
        return 'N';
    }

    protected function getPerformanceCoachingStatus(
        mixed $studentPerformanceCoachStartAndPause,
        string $isOldPc
    ): string {
        if ($isOldPc == PerformanceCoachCallSchedule::OLD_PERFORMANCE_COACH) {
            return 'N';
        }

        return $studentPerformanceCoachStartAndPause->last()?->status ==
            PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN ||
            $studentPerformanceCoachStartAndPause->last()?->status ==
                PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
            ? 'Y'
            : 'N';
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

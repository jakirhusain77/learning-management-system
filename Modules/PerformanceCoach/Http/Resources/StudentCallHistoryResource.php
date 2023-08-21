<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;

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
            'stuId' => $this->student->id,
            'pcName' => $this->performanceCoach?->full_name,
            'name' => $this->student->full_name,
            'email' => $this->student->email,
            'phone' => $this->student->phone,
            'country_code' => $this->student->countryRelation?->phone_code,
            'scheduleStartDate' => $this->due_on,
            'scheduleEndDate' => $this->booked_call ?? $this->overdue_on,
            'callInitAt' => $this->call_initiated_on,
            'callDuration' => $this->getCallDuration($this->call_duration),
            'recordingUrl' => $this->callOutcome?->link,
            'callCategory' => $this->category?->name,
            'callOutcome' => $this->callOutcome?->outcome,
            'reportReason' => $this->issue_reason,
            'reportComment' => $this->issue_comment,
            'oldPc' => $this->is_old_pc,
            'callType' =>
                $this->type === PerformanceCoachCallSchedule::TYPE_WEEKLY
                    ? 'Weekly'
                    : 'Booked',
            'callTypes' => $this->getTheCallType(),
            'callSuspended' => $this->suspended_category?->name,
            'isScheduleUpdated' => $this->getIfUpdated(
                $this->total_slot,
                $this->range_id
            ),
            'isScheduleEditable' => $this->getIfEditable($this),
            'inPauseStatus' => $this->getPerformanceCoachingStatus(
                $this->student->performanceCoachStartAndPause,
                $this->is_old_pc
            ),
            'isConflict' => $this->getIfConflicted(
                $this->overdue_on,
                $this->slots->pluck(['id'])->toArray(),
                $this->performance_coach_id
            ),
            'callUpdatedBy' => $this->getUpdatedByEnum(),
            'isCallUpdateble' => $this->is_update_able,
            'CallUpdateUserDetails' => $this->getCallUpdater(),
            'bookingDate' => !is_null($this->booked_call)
                ? $this->overdue_on
                : $this->booked_call, // which date(have to add a new column for this date in call schedules table[discussed with dipanjan da])
            'bookingTime' => getBookingTime($this->slots, $this->range),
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

    private function getIfEditable($pc_call_schedule): string
    {
        $editable = PerformanceCoachCallSchedule::query()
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

    private function getPerformanceCoachingStatus(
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

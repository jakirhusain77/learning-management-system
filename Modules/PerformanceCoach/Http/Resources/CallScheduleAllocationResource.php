<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;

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
            'name' => $this->student->full_name,
            'email' => $this->student->email,
            'scheduleStartDate' => $this->due_on,
            'scheduleEndDate' => $this->overdue_on,
            'callInitAt' => $this->call_initiated_on,
            'callDuration' => $this->getCallDuration($this->call_duration),
            'recordingUrl' => $this->callOutcome?->link,
            'callCategory' => $this->category?->name,
            'callOutcome' => $this->callOutcome?->outcome,
            'reportReason' => $this->issue_reason,
            'reportComment' => $this->issue_comment,
            'isScheduleUpdated' => $this->slot_id ? 'Y' : 'N',
            // 'isScheduleEditable' => $this->slot_id ? 'N' : 'Y',
            'isScheduleEditable' => $this->getIfEditable($this),
            /*
            ->whereNull('call_initiated_on')
                ->where('overdue_on', '>=', today()->format('Y-m-d'))
            */
            'isConflict' => $this->getIfConflicted($this->overdue_on, $this->slot, $this->performance_coach_id),
            'bookingDate' => $this->overdue_on, // which date(have to add a new column for this date in call schedules table[discussed with dipanjan da])
            'bookingTime' => $this->getBookingTime($this->slot),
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

    private function getIfEditable($pc_call_schedule){
        if(!$pc_call_schedule->slot_id){
            return 'N';
        }
        // if(is_null($pc_call_schedule->call_initiated_on))
        // return $pc_call_schedule->id;
        return $pc_call_schedule->whereNull('call_initiated_on')->where('overdue_on', '>=', today()->format('Y-m-d'));
            
    }

    private function getIfConflicted($overdue_on, $booked_slot, $pc_id){
        if(!is_null($overdue_on) && !is_null($booked_slot)){
            $block_slots = PerformanceCoachBlockSlot::where('performance_coach_id', $pc_id)->get();
            if($block_slots->count() > 0){
                foreach($block_slots as $value){
                    if(
                        $value->slot_id == $booked_slot->id &&
                        $overdue_on >= $value->start_date &&
                        $overdue_on <= $value->end_date
                    ){
                        return 'Y';
                    }
                }
            }
        }
        return 'N';
    }

    private function getBookingTime($slot){
        if(!is_null($slot)){
            return $slot->start_time;
        }
    }

    private function getCallDuration($getCallDuration){
        if(!is_null($getCallDuration)){
            return floor($getCallDuration / 60).':'.($getCallDuration -   floor($getCallDuration / 60) * 60);
        }
        return null;
    }
}

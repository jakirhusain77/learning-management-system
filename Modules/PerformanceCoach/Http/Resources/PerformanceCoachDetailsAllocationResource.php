<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PerformanceCoachDetailsAllocationResource extends JsonResource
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
            // 'startDate' => $this?->performanceCoach?->first_batch_starting_date,
            // 'endDate' => $this?->performanceCoach?->longest_batch_end_date,
            'status' => $this?->performanceCoach?->status == 1 ? 'active' : 'deactive',
            'processingInQueue' => 'N',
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
                        ])
                    ];
                })
                ->values()
                ->all(),
            'bootcamp' => $this->enrollments
                ->whereNotNull('bootcamp_id')
                ->unique('bootcamp_id')
                ->map(function ($item) {
                    return [
                        'bootcamp' => $item['bootcamp_name']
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
}

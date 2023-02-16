<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;

class AllocationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' => $this->student->id,
            'name' => $this->student->full_name,
            'email' => $this->student->email,
            // 'startDate' => $this->first_batch_starting_date,
            // 'endDate' => $this->longest_batch_end_date,
            'processingInQueue' => $this->status == PerformanceCoachStudents::PENDING ? 'Y' : 'N',
            'recentlyAdded' => $this->created_at > auth()->user()->last_login ? 'Y' : 'N',
            'status' => $this->status == 1 ? 'active' : 'deactive',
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

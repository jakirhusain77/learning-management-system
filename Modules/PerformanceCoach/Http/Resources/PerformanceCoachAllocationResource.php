<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PerformanceCoachAllocationResource extends JsonResource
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
            'id' => $this->student->id,
            'name' => $this->student->full_name,
            'email' => $this->student->email,
            'stuReg' => $this->student->reg_code,
            'phone' => $this->student->phone,
            'enrollFormFill' => $this->enrollment_form_filled(
                $this->student->enrollment_form_filled_at
            ),
            'allocatedPc' => $this->student->performanceCoach?->user->full_name,
            // 'allocatedPc' => $this->getPerformanceCoach($this->performanceCoach),
            'batchStatus' =>
                $this->student->enrollments->whereNotNull('batch_id')->count() > 0
                    ? 'Y'
                    : 'N',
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
                        ])
                    ];
                })
                ->values()
                ->all(),
            'bootcamp' => $this->student->enrollments
                ->whereNotNull('bootcamp_id')
                ->unique('bootcamp_id')
                ->map(function ($item) {
                    return [
                        'bootcamp' => $item['bootcamp_name']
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

    private function getPerformanceCoach($performance_coach){
        return $performance_coach;
        if(!is_null($performance_coach)){
            return $performance_coach?->user->full_name;
        }
    }

    /**
     * @param $enrollment_form_filled
     * @return string
     */
    protected function enrollment_form_filled($enrollment_form_filled): string
    {
        if (!is_null($enrollment_form_filled)) {
            return 'Y';
        }

        return 'N';
    }
}

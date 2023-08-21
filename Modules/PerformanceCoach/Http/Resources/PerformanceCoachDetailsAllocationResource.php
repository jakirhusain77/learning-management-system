<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;

class PerformanceCoachDetailsAllocationResource extends JsonResource
{
    protected static $pc_id;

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
            'country_code' => $this->countryRelation?->phone_code,
            'status' =>
                $this?->performanceCoaches
                    ->where('performance_coach_id', self::$pc_id)
                    ?->first()?->status == PerformanceCoachStudents::ACTIVE
                    ? 'active'
                    : 'deactive',
            'processingInQueue' => 'N',
            'inPauseStatus' =>
                $this->performanceCoachStartAndPause
                    ?->sortByDesc('id')
                    ?->first()?->status ==
                    PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN ||
                $this->performanceCoachStartAndPause
                    ?->sortByDesc('id')
                    ?->first()?->status ==
                    PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
                    ? 'Y'
                    : 'N',
            'performance_coaching_status' => $this->getStudentStatus(
                $this->performanceCoachStartAndPause
            ),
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
                        ]),
                        'status' => $enrollment->status
                    ];
                })
                ->values()
                ->all(),
            'bootcamp' => $this->enrollments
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

    public static function customCollection(
        $resource,
        $data
    ): AnonymousResourceCollection {
        //you can add as many params as you want.
        self::$pc_id = $data;
        return parent::collection($resource);
    }

    protected function getStudentStatus($performanceCoachRequests): string
    {
        $get_student_status = $performanceCoachRequests
            ->sortByDesc('id')
            ->first();

        if (!$get_student_status) {
            return 'NA';
        }

        if (
            $get_student_status->status ==
            PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE
        ) {
            return 'request_for_pause';
        } elseif (
            $get_student_status->status ==
            PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN
        ) {
            return 'Paused';
        } elseif (
            $get_student_status->status ==
            PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
        ) {
            return 'request_for_resume';
        }
        return 'NA';
    }
}

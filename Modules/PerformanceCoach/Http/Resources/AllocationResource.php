<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;

class AllocationResource extends JsonResource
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
            'country_code'=>$this->student->countryRelation?->phone_code,
            'phone' => $this->student->phone,
            'performance_coaching_status' => $this->getPauseResult(
                $this->student->performanceCoachStartAndPause
            ),
            'processingInQueue' =>
                $this->status == PerformanceCoachStudents::PENDING ? 'Y' : 'N',
            'recentlyAdded' =>
                $this->created_at > auth()->user()->last_login ? 'Y' : 'N',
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
}

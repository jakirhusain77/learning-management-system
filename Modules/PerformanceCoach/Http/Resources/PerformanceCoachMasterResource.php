<?php

namespace Modules\PerformanceCoach\Http\Resources;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\Student\Entities\Student;

class PerformanceCoachMasterResource extends JsonResource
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
            $this->merge(Arr::only(parent::toArray($request), ['id'])),
            'pcName' => $this->full_name,
            'currentAllocation' => ($currentAllocations = Student::query()
                ->where('status', '=', Student::ACTIVE)
                ->whereRelation(
                    'performanceCoach',
                    fn(Builder $builder) => $builder
                        ->where('performance_coach_id', $this->id)
                        ->where('status', PerformanceCoachStudents::ACTIVE)
                )
                ->when(
                    !is_null(request('search')),
                    fn(Builder $builder) => $builder->where(function ($query) {
                        $query
                            ->where('id', 'LIKE', '%' . request('search') . '%')
                            ->orWhere(
                                'email',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->orWhere(
                                'full_name',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->orWhere(
                                'phone',
                                'LIKE',
                                '%' . request('search') . '%'
                            );
                    })
                )
                ->count()),
            'onSchedule' => PerformanceCoachCallSchedule::query()
                ->where(
                    fn(Builder $query) => $query
                        ->where(
                            'status',
                            '=',
                            PerformanceCoachCallSchedule::ACTIVE
                        )
                        ->whereRelation(
                            'student',
                            'status',
                            '=',
                            Student::ACTIVE
                        )
                        ->where('performance_coach_id', '=', $this->id)
                        ->whereNotNull('call_initiated_on')
                        ->whereColumn('overdue_on', '>=', 'call_initiated_on')
                )
                ->count(),
            'missed' => PerformanceCoachCallSchedule::query()
                ->where(
                    fn(Builder $query) => $query
                        ->where(
                            'status',
                            '=',
                            PerformanceCoachCallSchedule::ACTIVE
                        )
                        ->whereRelation(
                            'student',
                            'status',
                            '=',
                            Student::ACTIVE
                        )
                        ->where('performance_coach_id', '=', $this->id)
                        ->whereNull('call_initiated_on')
                        ->where('overdue_on', '<', today()->format('Y-m-d'))
                )
                ->count(),
            'slipped' => PerformanceCoachCallSchedule::query()
                ->where(
                    fn(Builder $query) => $query
                        ->where(
                            'status',
                            '=',
                            PerformanceCoachCallSchedule::ACTIVE
                        )
                        ->whereRelation(
                            'student',
                            'status',
                            '=',
                            Student::ACTIVE
                        )
                        ->where('performance_coach_id', '=', $this->id)
                        ->whereNotNull('call_initiated_on')
                        ->whereColumn('overdue_on', '<', 'call_initiated_on')
                )
                ->count(),
            'upcoming' => ($upComingCallsCount = PerformanceCoachCallSchedule::query()
                ->where(
                    fn(Builder $query) => $query
                        ->where(
                            'status',
                            '=',
                            PerformanceCoachCallSchedule::ACTIVE
                        )
                        ->whereRelation(
                            'student',
                            'status',
                            '=',
                            Student::ACTIVE
                        )
                        ->where('performance_coach_id', '=', $this->id)
                        ->whereNull('call_initiated_on')
                        ->where('overdue_on', '>=', today()->format('Y-m-d'))
                        ->upcomingCallsWithRange(
                            $request->get('startDate'),
                            $request->get('endDate')
                        )
                )
                ->count()),
            'overburdened' => $this->isOverBurdened(
                $request,
                $upComingCallsCount,
                $this->id
            ),
            'availableAllocationAsStudent' => $this->getAvailableAllocationAsStudent(
                $request,
                $upComingCallsCount
            ),
            'revokeAllocationAsStudent' => $this->getRevokeAllocationAsStudent(
                $request,
                $upComingCallsCount
            ),
            'availableAllocationAsCall' =>
                $upComingCallsCount < $request->calls
                    ? $request->calls - $upComingCallsCount
                    : null,
            'revokeAllocation' =>
                $upComingCallsCount > $request->calls
                    ? $upComingCallsCount - $request->calls
                    : null
        ];
    }

    private function isOverBurdened(
        Request $request,
        $upComingCalls,
        $pcId
    ): string {
        $requestPcIds = collect($request->get('pcId'));

        $filteredPcId = $requestPcIds->filter(function ($item) use ($pcId) {
            return $item == $pcId;
        });

        if ($filteredPcId->count() <= 0) {
            return User::USER_PERFORMANCE_COACH_NOT_CHECKED;
        }

        if (
            !is_null($request->get('eachCallDuration')) &&
            !is_null($request->get('dailyTotalCallDuration')) &&
            !is_null($request->get('startDate')) &&
            !is_null($request->get('endDate'))
        ) {
            // make carbon instance of start date and end date and their difference in days
            $startDate = Carbon::make($request->get('startDate'))->format(
                'Y-m-d'
            );
            $endDate = Carbon::make($request->get('endDate'))->format('Y-m-d');
            $diffInDays = Carbon::make($startDate)->diffInDays($endDate);

            $calculatedCallsCount =
                ($request->get('dailyTotalCallDuration') /
                    $request->get('eachCallDuration')) *
                formatDiffInDays($diffInDays);

            return $upComingCalls <= $calculatedCallsCount
                ? User::USER_PERFORMANCE_COACH_NOT_OVER_BURDENED
                : User::USER_PERFORMANCE_COACH_OVER_BURDENED;
        }

        return User::USER_PERFORMANCE_COACH_NOT_CHECKED;
    }

    /**
     * @param Request $request
     * @param int $upComingCallsCount
     * @return float|null
     */
    private function getAvailableAllocationAsStudent(
        Request $request,
        int $upComingCallsCount
    ): ?float {
        // check if the request has start date and end date
        if (!$request->has('startDate') || !$request->has('endDate')) {
            return null;
        }

        // make carbon instance of start date and end date and their difference in days
        $startDate = Carbon::make($request->get('startDate'))->format('Y-m-d');
        $endDate = Carbon::make($request->get('endDate'))->format('Y-m-d');
        $diffInDays = Carbon::make($startDate)->diffInDays($endDate);

        return $upComingCallsCount / formatDiffInDays($diffInDays) <
            $request->students
            ? round(
                $request->students -
                    $upComingCallsCount / formatDiffInDays($diffInDays)
            )
            : null;
    }

    /**
     * @param Request $request
     * @param int $upComingCallsCount
     * @return float|null
     */
    private function getRevokeAllocationAsStudent(
        Request $request,
        int $upComingCallsCount
    ): ?float {
        // check if the request has start date and end date
        if (!$request->has('startDate') || !$request->has('endDate')) {
            return null;
        }

        // make carbon instance of start date and end date and their difference in days
        $startDate = Carbon::make($request->get('startDate'))->format('Y-m-d');
        $endDate = Carbon::make($request->get('endDate'))->format('Y-m-d');
        $diffInDays = Carbon::make($startDate)->diffInDays($endDate);

        return $upComingCallsCount != 0 &&
            $upComingCallsCount / formatDiffInDays($diffInDays) >
                $request->students
            ? round(
                $upComingCallsCount / formatDiffInDays($diffInDays) -
                    $request->students
            )
            : null;
    }
}

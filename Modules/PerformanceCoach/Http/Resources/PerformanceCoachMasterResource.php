<?php

namespace Modules\PerformanceCoach\Http\Resources;

use App\Models\User;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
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
                        ->upcomingWeekCalls(\request()->all())
                )
                ->count()),
            'overburdened' => $this->isOverBurdened(
                $request,
                $upComingCallsCount,
                $this->id
            ),
            'availableAllocationAsStudent' =>
                $request->has('upcomingCallWeeklyRange') &&
                $upComingCallsCount != 0 &&
                $upComingCallsCount / $request->upcomingCallWeeklyRange <
                    $request->students
                    ? round(
                        $request->students -
                            $upComingCallsCount /
                                $request->upcomingCallWeeklyRange
                    )
                    : null,
            'revokeAllocationAsStudent' =>
                $request->has('upcomingCallWeeklyRange') &&
                $upComingCallsCount != 0 &&
                $upComingCallsCount / $request->upcomingCallWeeklyRange >
                    $request->students
                    ? round(
                        $upComingCallsCount /
                            $request->upcomingCallWeeklyRange -
                            $request->students
                    )
                    : null,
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
            !is_null($request->get('upcomingCallWeeklyRange'))
        ) {
            $calculatedCallsCount =
                ($request->get('dailyTotalCallDuration') /
                    $request->get('eachCallDuration')) *
                $request->get('upcomingCallWeeklyRange');

            return $upComingCalls <= $calculatedCallsCount
                ? User::USER_PERFORMANCE_COACH_NOT_OVER_BURDENED
                : User::USER_PERFORMANCE_COACH_OVER_BURDENED;
        }

        return User::USER_PERFORMANCE_COACH_NOT_CHECKED;
    }
}

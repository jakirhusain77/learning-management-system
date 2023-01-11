<?php

namespace Modules\PerformanceCoach\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\Student\Entities\Student;

class PerformanceCoachMasterResource extends JsonResource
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
            $this->merge(
                Arr::only(parent::toArray($request), ['id'])
            ),
            'pcName' => $this->full_name,
            'currentAllocation' => Student
                            ::query()
                            ->where('status', '=', Student::ACTIVE)
                            ->whereRelation(
                                'performanceCoach',
                                'performance_coach_id',
                                '=',
                                $this->id
                            )
                            ->whereRelation(
                                'performanceCoach',
                                'first_batch_starting_date',
                                '<=',
                                today()->format('Y-m-d')
                            )
                            ->whereRelation(
                                'performanceCoach',
                                'longest_batch_end_date',
                                '>=',
                                today()->format('Y-m-d')
                            )
                            ->when(
                                !is_null(request('allocationType')) &&
                                    request('allocationType') === 'currentAllocation',
                                fn(Builder $builder) => $builder->where(function ($query) {
                                    $query
                                        ->whereRelation(
                                            'performanceCoach',
                                            'first_batch_starting_date',
                                            '<=',
                                            today()->format('Y-m-d')
                                        )
                                        ->whereRelation(
                                            'performanceCoach',
                                            'longest_batch_end_date',
                                            '>=',
                                            today()->format('Y-m-d')
                                        );
                                })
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
                            ->count(),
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
                                    ->whereColumn(
                                        'overdue_on',
                                        '>=',
                                        'call_initiated_on'
                                    )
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
                                    ->whereColumn(
                                        'overdue_on',
                                        '<',
                                        'call_initiated_on'
                                    )
                            )
                            ->count(),
            'upcoming' => PerformanceCoachCallSchedule::query()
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
                                    ->where(
                                        'overdue_on',
                                        '>=',
                                        today()->format('Y-m-d')
                                    )
                            )
                            ->count(),
        ];
    }
}

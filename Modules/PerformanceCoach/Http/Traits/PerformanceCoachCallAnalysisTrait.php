<?php

namespace Modules\PerformanceCoach\Http\Traits;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;
use Modules\PerformanceCoach\Entities\PerformanceCoachCategory;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachPastCallAnalyticsResource;

trait PerformanceCoachCallAnalysisTrait
{
    public function callAnalytics(): AnonymousResourceCollection
    {
        $requestData = request()->all();
        $validatedData = Validator::make($requestData, [
            'callType' => [
                'required',
                'string',
                'max:255',
                'in:missed,onSchedule'
            ],
            'duration' => [
                'required_without_all:durationStartDate,durationEndDate',
                'max:255',
                'int'
            ],
            'durationStartDate' => [
                'required_without:duration',
                'date',
                'date_format:d-m-Y',
                'before:durationEndDate'
            ],
            'durationEndDate' => [
                'required_with:durationStartDate',
                'required_without:duration',
                'date',
                'date_format:d-m-Y',
                'after_or_equal:durationEndDate'
            ]
        ])->validate();

        // get all the performance coach categories and pass that to the request
        $performanceCoachCategories = PerformanceCoachCategory::all();
        request()->merge([
            'performanceCoachCategories' => $performanceCoachCategories
        ]);

        $data = User::query()
            ->select(['id', 'full_name', 'status'])
            ->whereHas('roles', function ($q) {
                $q->where('name', 'Performance Coach');
            })
            ->withCount([
                'pcAllocatedCalls as missed_calls_count' => function (
                    $builder
                ) use ($validatedData) {
                    $builder
                        ->missedCall()
                        ->when(
                            request()->has('duration') &&
                                !request()->has('durationStartDate') &&
                                !request()->has('durationEndDate') &&
                                $validatedData['duration'] > 0,
                            function ($builder) use ($validatedData) {
                                // get the calls where overdue_on is greater than the today plus the duration days
                                $builder
                                    ->where(
                                        'overdue_on',
                                        '>=',
                                        today()
                                            ->subDays(
                                                $validatedData['duration'] - 1
                                            )
                                            ->format('Y-m-d')
                                    )
                                    ->where(
                                        'overdue_on',
                                        '<=',
                                        today()->format('Y-m-d')
                                    );
                            }
                        )
                        ->when(
                            request()->has('durationStartDate') &&
                                request()->has('durationEndDate') &&
                                !request()->has('duration'),
                            function ($builder) use ($validatedData) {
                                // get the calls where overdue_on is greater than equal to the durationStartDate and less than the durationEndDate
                                $builder->whereBetween('overdue_on', [
                                    Carbon::parse(
                                        $validatedData['durationStartDate']
                                    )->format('Y-m-d'),
                                    Carbon::parse(
                                        $validatedData['durationEndDate']
                                    )->format('Y-m-d')
                                ]);
                            }
                        );
                },
                'pcAllocatedCalls as skipped_calls_count' => function (
                    $builder
                ) use ($validatedData) {
                    $builder
                        ->slippedCall()
                        ->when(
                            request()->has('duration') &&
                                !request()->has('durationStartDate') &&
                                !request()->has('durationEndDate') &&
                                $validatedData['duration'] > 0,
                            function ($builder) use ($validatedData) {
                                // get the calls where overdue_on is greater than the today plus the duration days
                                $builder
                                    ->where(
                                        'overdue_on',
                                        '>=',
                                        today()
                                            ->subDays(
                                                $validatedData['duration'] - 1
                                            )
                                            ->format('Y-m-d')
                                    )
                                    ->where(
                                        'overdue_on',
                                        '<=',
                                        today()->format('Y-m-d')
                                    );
                            }
                        )
                        ->when(
                            request()->has('durationStartDate') &&
                                request()->has('durationEndDate') &&
                                !request()->has('duration'),
                            function ($builder) use ($validatedData) {
                                // get the calls where overdue_on is greater than equal to the durationStartDate and less than the durationEndDate
                                $builder->whereBetween('overdue_on', [
                                    Carbon::parse(
                                        $validatedData['durationStartDate']
                                    )->format('Y-m-d'),
                                    Carbon::parse(
                                        $validatedData['durationEndDate']
                                    )->format('Y-m-d')
                                ]);
                            }
                        );
                }
            ])
            ->with([
                'pcAllocatedCalls' => function ($builder) use ($validatedData) {
                    $builder
                        ->onSchedule()
                        ->when(
                            request()->has('duration') &&
                                !request()->has('durationStartDate') &&
                                !request()->has('durationEndDate') &&
                                $validatedData['duration'] > 0,
                            function ($builder) use ($validatedData) {
                                // get the calls where overdue_on is greater than the today plus the duration days
                                $builder
                                    ->where(
                                        'overdue_on',
                                        '>=',
                                        today()
                                            ->subDays(
                                                $validatedData['duration'] - 1
                                            )
                                            ->format('Y-m-d')
                                    )
                                    ->where(
                                        'overdue_on',
                                        '<=',
                                        today()->format('Y-m-d')
                                    );
                            }
                        )
                        ->when(
                            request()->has('durationStartDate') &&
                                request()->has('durationEndDate') &&
                                !request()->has('duration'),
                            function ($builder) use ($validatedData) {
                                // get the calls where overdue_on is greater than equal to the durationStartDate and less than the durationEndDate
                                $builder->whereBetween('overdue_on', [
                                    Carbon::parse(
                                        $validatedData['durationStartDate']
                                    )->format('Y-m-d'),
                                    Carbon::parse(
                                        $validatedData['durationEndDate']
                                    )->format('Y-m-d')
                                ]);
                            }
                        );
                }
            ])
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'first_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'last_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->paginate(request()->has('rows') ? request()->get('rows') : 15);
        return PerformanceCoachPastCallAnalyticsResource::collection(
            $data
        )->additional([
            'meta' => [
                'range' => rangeForPagination($data)
            ]
        ]);
    }
}

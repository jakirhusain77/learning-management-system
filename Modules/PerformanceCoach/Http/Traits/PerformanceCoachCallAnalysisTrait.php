<?php

namespace Modules\PerformanceCoach\Http\Traits;

use App\Models\User;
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
                'max:1000',
                'int'
            ],
            'durationStartDate' => [
                'required_without:duration',
                'date',
                'date_format:Y-m-d',
                'before_or_equal:durationEndDate'
            ],
            'durationEndDate' => [
                'required_with:durationStartDate',
                'required_without:duration',
                'date',
                'date_format:Y-m-d',
                'after_or_equal:durationStartDate'
            ]
        ])->validate();

        // get all the performance coach categories and pass that to the request
        $performanceCoachCategories = PerformanceCoachCategory::all();
        request()->merge([
            'performanceCoachCategories' => $performanceCoachCategories
        ]);

        // get the performance coach users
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
                        ->filterByDurationForPastCallAnalytics($validatedData)
                        ->filterByDurationDateRangeForPastCallAnalytics(
                            $validatedData
                        );
                },
                'pcAllocatedCalls as skipped_calls_count' => function (
                    $builder
                ) use ($validatedData) {
                    $builder
                        ->slippedCall()
                        ->filterByDurationForPastCallAnalytics($validatedData)
                        ->filterByDurationDateRangeForPastCallAnalytics(
                            $validatedData
                        );
                }
            ])
            ->with([
                'pcAllocatedCalls' => function ($builder) use ($validatedData) {
                    $builder
                        ->onSchedule()
                        ->filterByDurationForPastCallAnalytics($validatedData)
                        ->filterByDurationDateRangeForPastCallAnalytics(
                            $validatedData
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
                        ->orWhere('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'email',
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
            ->paginate(
                request()->has('rows') ? request()->get('rows') : 15,
                pageName: 'cursor'
            );

        // return the response
        return PerformanceCoachPastCallAnalyticsResource::collection(
            $data
        )->additional([
            'meta' => [
                'range' => rangeForPagination($data)
            ]
        ]);
    }
}

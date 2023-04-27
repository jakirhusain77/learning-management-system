<?php

namespace Modules\PerformanceCoach\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachMasterResource;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachResource;
use Modules\PerformanceCoach\Http\Traits\PCMasterTrait;
use Modules\PerformanceCoach\Repositories\Interfaces\CoachRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Interfaces\PerformanceCoachCallRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Interfaces\StudentForPerformanceCoachRepositoryInterface;
use Modules\Student\Entities\Student;

class PerformanceCoachController extends Controller
{
    use PCMasterTrait;

    public function __construct(
        protected PerformanceCoachCallRepositoryInterface $performanceCoachCallRepository,
        protected StudentForPerformanceCoachRepositoryInterface $performanceCoachRepository,
        protected CoachRepositoryInterface $coachRepository
    ) {
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function coach_list(): AnonymousResourceCollection
    {
        $rows = 500;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return PerformanceCoachResource::collection(
            $this->coachRepository->allWithSearch(['*'], [], $rows)
        );
    }

    public function coach_list_with_array_of_id()
    {
        return apiResponse(
            $this->coachRepository->searchPCWithArray(['id', 'full_name'])
        );
    }

    /**
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function coach_list_details()
    {
        $requestData = request()->all();

        $validatedData = Validator::make($requestData, [
            'pcId' => ['nullable', 'array'],
            'pcId.*' => ['required_with:pcId', 'integer', 'exists:users,id'],
            'dailyTotalCallDuration' => ['nullable', 'integer', 'min:1'],
            'eachCallDuration' => ['nullable', 'integer', 'min:1'],
            'startDate' => [
                'required_with:endDate',
                'date',
                'date_format:Y-m-d'
            ],
            'endDate' => [
                'required_with:startDate',
                'date',
                'date_format:Y-m-d'
            ]
        ])->validate();

        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        if (
            request()->has('pcId') &&
            count(request('pcId')) > 0 &&
            is_null(request('startDate')) &&
            is_null(request('endDate'))
        ) {
            return apiResponse(
                '',
                'Please select a range to view upcoming calls for',
                'error',
                422
            );
        }

        if (
            request()->has('pcId') &&
            count(request('pcId')) > 0 &&
            !is_null(request('startDate')) &&
            !is_null(request('endDate')) &&
            !is_null(request('dailyTotalCallDuration')) &&
            !is_null(request('eachCallDuration'))
        ) {
            // make carbon instance of start and end date
            $startDate = Carbon::make(request('startDate'))->format('Y-m-d');
            $endDate = Carbon::make(request('endDate'))->format('Y-m-d');

            $diffInDays = Carbon::parse($startDate)->diffInDays($endDate);

            $calculatedCallsCount =
                round(
                    ($requestData['dailyTotalCallDuration'] /
                        $requestData['eachCallDuration']) *
                        $diffInDays ==
                    0
                        ? 1
                        : $diffInDays
                ) ?? null;

            // round up to nearest integer
            $calculatedStudentsCount =
                round(
                    $requestData['dailyTotalCallDuration'] /
                        $requestData['eachCallDuration']
                ) ?? null;
            request()->merge([
                'calls' => $calculatedCallsCount,
                'students' => $calculatedStudentsCount
            ]);
        }

        return PerformanceCoachMasterResource::collection(
            $this->coachRepository->allWithSearch(['*'], [], $rows)
        )->additional([
            'meta' => [
                'pcOverburdened' => $this->checkIfPcOverBurdened(
                    $validatedData['pcId'] ?? []
                ),
                'totalData' => $this->coachRepository->allWithSearchWithOutPaginationCount(),
                'range' => $this->calculateRangeForCursors($rows),
                'optimalAllocation' => [
                    'call' => $calculatedCallsCount ?? null,
                    'student' => $calculatedStudentsCount ?? null
                ]
            ]
        ]);
    }

    public function checkIfPcOverBurdened(array $pcId)
    {
        $performanceCoaches = User::query()
            ->whereIn('id', $pcId)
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
            ->with(['pcAllocatedCalls.student'])
            ->with('roles')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'Performance Coach');
            })
            ->get();

        $count = 0;
        foreach ($performanceCoaches as $performanceCoach) {
            $queryBuilder = $performanceCoach->pcAllocatedCalls
                ->where('status', PerformanceCoachCallSchedule::ACTIVE)
                ->where('student.status', Student::ACTIVE)
                ->whereNull('call_initiated_on')
                ->where('overdue_on', '>=', today()->format('Y-m-d'));

            // Filter by upcoming call days range
            if (
                !is_null(request()->get('startDate')) &&
                !is_null(request()->get('endDate'))
            ) {
                $queryBuilder = $queryBuilder->whereBetween('overdue_on', [
                    request()->get('startDate'),
                    request()->get('endDate')
                ]);
            }

            // Get count of matching records
            $upComingCallsCount = $queryBuilder->count();

            if (
                !is_null(request()->get('eachCallDuration')) &&
                !is_null(request()->get('dailyTotalCallDuration')) &&
                !is_null(request()->get('startDate')) &&
                !is_null(request()->get('endDate'))
            ) {
                // make carbon instance of start date and end date and their difference in days
                $startDate = Carbon::make(request()->get('startDate'))->format(
                    'Y-m-d'
                );
                $endDate = Carbon::make(request()->get('endDate'))->format(
                    'Y-m-d'
                );
                $diffInDays = Carbon::make($startDate)->diffInDays($endDate);

                $calculatedCallsCount =
                    (request()->get('dailyTotalCallDuration') /
                        request()->get('eachCallDuration')) *
                    formatDiffInDays($diffInDays);
                if ($upComingCallsCount > $calculatedCallsCount) {
                    return User::USER_PERFORMANCE_COACH_OVER_BURDENED;
                } else {
                    $count++;
                }
            }
        }

        if ($count == count($pcId) && $count != 0) {
            return User::USER_PERFORMANCE_COACH_NOT_OVER_BURDENED;
        }

        return User::USER_PERFORMANCE_COACH_NOT_CHECKED;
    }
}

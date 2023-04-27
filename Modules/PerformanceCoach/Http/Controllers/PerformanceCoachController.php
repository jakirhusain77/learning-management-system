<?php

namespace Modules\PerformanceCoach\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachRange;
use Modules\PerformanceCoach\Entities\PerformanceCoachSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachMasterResource;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachResource;
use Modules\PerformanceCoach\Http\Traits\PCMasterTrait;
use Modules\PerformanceCoach\Repositories\Interfaces\CoachRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Interfaces\PerformanceCoachCallRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Interfaces\StudentForPerformanceCoachRepositoryInterface;
use Modules\Student\Entities\Student;
use Modules\StudentPerformanceCoach\Http\Controllers\StudentPerformanceCoachController;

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

    /**
     * @param Request $request
     * @param string $date
     * @return JsonResponse
     */
    public function slotsIndex(Request $request, string $date)
    {
        $request->request->add(['date' => $date]);

        $validatedData = $request->validate([
            'date' => ['required', 'date', 'date_format:Y-m-d'],
            'student_id' => ['required', 'integer', 'exists:students,id']
        ]);

        $currentTime = now()->format('H:i:00');

        $performanceCoachId = User::query()
            ->where('id', auth()->user()->id)
            ->where('status', User::USER_APPROVED)
            ->first()?->id;

        if (Carbon::make($date)->equalTo(today()->format('Y-m-d'))) {
            $slots = PerformanceCoachSlot::query()
                ->where('start_time', '>', $currentTime)
                ->get();
        } else {
            $slots = PerformanceCoachSlot::all();
        }

        $performanceCoachBlockedSlot = PerformanceCoachBlockSlot::query()
            ->where(function ($builder) use ($date, $performanceCoachId) {
                $builder
                    ->where('performance_coach_id', $performanceCoachId)
                    ->whereRaw('? BETWEEN start_date AND end_date', [$date]);
            })
            ->get()
            ->pluck('slot_id');

        $calls = PerformanceCoachCallSchedule::query()
            ->where('performance_coach_id', $performanceCoachId)
            ->whereHas('slots')
            ->whereDate('overdue_on', $date)
            ->select(['id', 'student_id'])
            ->with([
                'slots',
                'student' => function ($builder) {
                    $builder->select(['id', 'full_name', 'email', 'phone']);
                }
            ])
            ->get();

        $slotsFormCalls = $calls
            ->pluck(['slots'])
            ->map(function ($item) {
                return $item->pluck('id')->toArray();
            })
            ->flatten()
            ->unique();

        $bookedSlots = $slots->filter(function ($item) use ($slotsFormCalls) {
            return $slotsFormCalls->contains($item['id']);
        });

        // check if this user has an  email in the other system
        $otherSystemEmail = auth()
            ->user()
            ->emails->where('domain', env('OTHER_APP_DOMAIN_NAME'))
            ->first()?->email;

        if (is_null($otherSystemEmail)) {
            $bookedSlotsFromOtherSystem = collect([]);
        } else {
            $bookedSlotsFromOtherSystem = app(
                StudentPerformanceCoachController::class
            )->getBookedSlotsFromOtherSystem($otherSystemEmail, $date, $date);
        }

        $bookedSlotsWithStudentDetails = $bookedSlots->map(function (
            $item
        ) use ($slotsFormCalls, $performanceCoachBlockedSlot, $calls) {
            $call = $calls
                ->filter(function ($call) use ($item) {
                    return $call->slots->contains($item['id']);
                })
                ->first();

            $studentDetails = [
                'name' => $call?->student?->full_name,
                'email' => $call?->student?->email,
                'phone' => $call?->student?->phone
            ];

            return [
                'slotId' => $item['id'],
                'start-time' =>
                    Carbon::make($item['start_time'])->format('H:i') . ' hrs',
                'end_time' =>
                    Carbon::make($item['end_time'])->format('H:i') . ' hrs',
                'availability' => app(
                    StudentPerformanceCoachController::class
                )->checkSlotAvailability(
                    $item,
                    $performanceCoachBlockedSlot,
                    $slotsFormCalls
                ),
                'studentDetails' => $studentDetails,
                'domain' => env('APP_DOMAIN_NAME')
            ];
        });

        /*
         * check if the $bookedSlotsFromOtherSystem is not empty then merge
         * the $bookedSlotsFromOtherSystem with $bookedSlots
         */
        if (
            $bookedSlots->isNotEmpty() &&
            $bookedSlotsFromOtherSystem->isNotEmpty() &&
            $bookedSlotsWithStudentDetails->isNotEmpty()
        ) {
            $bookedSlotsWithStudentDetails = $bookedSlotsWithStudentDetails->merge(
                $bookedSlotsFromOtherSystem
            );
        } elseif (
            $bookedSlotsFromOtherSystem->isNotEmpty() &&
            $bookedSlotsWithStudentDetails->isEmpty()
        ) {
            $bookedSlotsWithStudentDetails = $bookedSlotsFromOtherSystem;
        }

        // filter the slots where $bookedSlots not contain the id
        $openSlots = $slots->filter(function ($item) use ($bookedSlots) {
            return !$bookedSlots->contains($item);
        });

        $openSlots = $openSlots
            ->map(function ($item) use (
                $performanceCoachBlockedSlot,
                $slotsFormCalls
            ) {
                return [
                    'slotId' => $item['id'],
                    'start-time' =>
                        Carbon::make($item['start_time'])->format('H:i') .
                        ' hrs',
                    'end_time' =>
                        Carbon::make($item['end_time'])->format('H:i') . ' hrs',
                    'availability' => app(
                        StudentPerformanceCoachController::class
                    )->checkSlotAvailability(
                        $item,
                        $performanceCoachBlockedSlot,
                        $slotsFormCalls
                    ),
                    'studentDetails' => null,
                    'domain' => env('APP_DOMAIN_NAME')
                ];
            })
            ->unique('slotId');

        // check if $bookedSlotsWithStudentDetails is empty
        if ($bookedSlotsWithStudentDetails->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'fixed-slots' => $openSlots->sortBy('slotId')->values(),
                'studentAvailability' => app(
                    StudentPerformanceCoachController::class
                )->checkStudentWeekDayAvailability(
                    $validatedData['student_id'],
                    $date
                )
            ]);
        }

        // reject all $openSlots where the id is in $bookedSlotsWithStudentDetails
        $openSlots = $openSlots->reject(function ($item) use (
            $bookedSlotsWithStudentDetails
        ) {
            return $bookedSlotsWithStudentDetails->contains($item['slotId']);
        });

        $allSlots = $bookedSlotsWithStudentDetails->merge($openSlots);

        return response()->json([
            'status' => 'success',
            'fixed-slots' => $allSlots
                ->sortBy('slotId')
                ->unique('slotId')
                ->values(),
            'studentAvailability' => app(
                StudentPerformanceCoachController::class
            )->checkStudentWeekDayAvailability(
                $validatedData['student_id'],
                $date
            )
        ]);
    }

    /**
     * @param $startDate
     * @param $endDate
     * @return JsonResponse
     */
    public function getSlotsAndRanges(
        $startDate = null,
        $endDate = null
    ): JsonResponse {
        if (!is_null($startDate) && !is_null($endDate)) {
            $validatedData = Validator::make(
                ['startDate' => $startDate, 'endDate' => $endDate],
                [
                    'startDate' => ['required', 'date', 'date_format:Y-m-d'],
                    'endDate' => ['required', 'date', 'date_format:Y-m-d']
                ]
            )->validate();

            $currentTime = now()->format('H:i:00');

            $performanceCoachId = User::query()
                ->where('id', auth()->user()->id)
                ->where('status', PerformanceCoachStudents::ACTIVE)
                ->first()?->id;

            if (
                Carbon::make($validatedData['startDate'])->equalTo(
                    today()->format('Y-m-d')
                ) &&
                Carbon::make($validatedData['endDate'])->equalTo(
                    today()->format('Y-m-d')
                )
            ) {
                $slots = PerformanceCoachSlot::query()
                    ->where('start_time', '>', $currentTime)
                    ->get();
            } else {
                $slots = PerformanceCoachSlot::all();
            }

            $performanceCoachBlockedSlot = PerformanceCoachBlockSlot::query()
                ->where(function ($builder) use (
                    $validatedData,
                    $performanceCoachId
                ) {
                    $builder
                        ->where('performance_coach_id', $performanceCoachId)
                        ->whereRaw('? BETWEEN start_date AND end_date', [
                            $validatedData['startDate']
                        ]);
                })
                ->orWhere(function ($builder) use (
                    $validatedData,
                    $performanceCoachId
                ) {
                    $builder
                        ->where('performance_coach_id', $performanceCoachId)
                        ->whereRaw('? BETWEEN start_date AND end_date', [
                            $validatedData['endDate']
                        ]);
                })
                ->get()
                ->pluck('slot_id');

            $calls = PerformanceCoachCallSchedule::query()
                ->where('performance_coach_id', $performanceCoachId)
                ->whereHas('slots')
                ->whereBetween('overdue_on', [
                    $validatedData['startDate'],
                    $validatedData['endDate']
                ])
                ->select(['id', 'student_id'])
                ->with([
                    'slots',
                    'student' => function ($builder) {
                        $builder->select(['id', 'full_name', 'email', 'phone']);
                    }
                ])
                ->get();

            $slotsFormCalls = $calls
                ->pluck(['slots'])
                ->map(function ($item) {
                    return $item->pluck('id')->toArray();
                })
                ->flatten()
                ->unique();

            $bookedSlots = $slots->filter(function ($item) use (
                $slotsFormCalls
            ) {
                return $slotsFormCalls->contains($item['id']);
            });

            // check if this user has an  email in the other system
            $otherSystemEmail = auth()
                ->user()
                ->emails->where('domain', env('OTHER_APP_DOMAIN_NAME'))
                ->first()?->email;

            if (is_null($otherSystemEmail)) {
                $bookedSlotsFromOtherSystem = collect([]);
            } else {
                $bookedSlotsFromOtherSystem = app(
                    StudentPerformanceCoachController::class
                )->getBookedSlotsFromOtherSystem(
                    $otherSystemEmail,
                    $validatedData['startDate'],
                    $validatedData['endDate']
                );
            }

            $bookedSlotsWithStudentDetails = $bookedSlots->map(function (
                $item
            ) use ($slotsFormCalls, $performanceCoachBlockedSlot, $calls) {
                $call = $calls
                    ->filter(function ($call) use ($item) {
                        return $call->slots->contains($item['id']);
                    })
                    ->first();

                $studentDetails = [
                    'name' => $call?->student?->full_name,
                    'email' => $call?->student?->email,
                    'phone' => $call?->student?->phone
                ];

                return [
                    'slotId' => $item['id'],
                    'start-time' =>
                        Carbon::make($item['start_time'])->format('H:i') .
                        ' hrs',
                    'end_time' =>
                        Carbon::make($item['end_time'])->format('H:i') . ' hrs',
                    'availability' => app(
                        StudentPerformanceCoachController::class
                    )->checkSlotAvailability(
                        $item,
                        $performanceCoachBlockedSlot,
                        $slotsFormCalls
                    ),
                    'studentDetails' => $studentDetails,
                    'domain' => env('APP_DOMAIN_NAME')
                ];
            });

            /*
             * check if the $bookedSlotsFromOtherSystem is not empty then merge
             * the $bookedSlotsFromOtherSystem with $bookedSlots
             */
            if (
                $bookedSlots->isNotEmpty() &&
                $bookedSlotsFromOtherSystem->isNotEmpty() &&
                $bookedSlotsWithStudentDetails->isNotEmpty()
            ) {
                $bookedSlotsWithStudentDetails = $bookedSlotsWithStudentDetails->merge(
                    $bookedSlotsFromOtherSystem
                );
            } elseif (
                $bookedSlotsFromOtherSystem->isNotEmpty() &&
                $bookedSlotsWithStudentDetails->isEmpty()
            ) {
                $bookedSlotsWithStudentDetails = $bookedSlotsFromOtherSystem;
            }

            // filter the slots where $bookedSlots not contain the id
            $openSlots = $slots->filter(function ($item) use ($bookedSlots) {
                return !$bookedSlots->contains($item);
            });

            $openSlots = $openSlots
                ->map(function ($item) use (
                    $performanceCoachBlockedSlot,
                    $slotsFormCalls
                ) {
                    return [
                        'slotId' => $item['id'],
                        'start-time' =>
                            Carbon::make($item['start_time'])->format('H:i') .
                            ' hrs',
                        'end_time' =>
                            Carbon::make($item['end_time'])->format('H:i') .
                            ' hrs',
                        'availability' => app(
                            StudentPerformanceCoachController::class
                        )->checkSlotAvailability(
                            $item,
                            $performanceCoachBlockedSlot,
                            $slotsFormCalls
                        ),
                        'studentDetails' => null,
                        'domain' => env('APP_DOMAIN_NAME')
                    ];
                })
                ->unique('slotId');

            // check if $bookedSlotsWithStudentDetails is empty
            if ($bookedSlotsWithStudentDetails->isEmpty()) {
                return response()->json([
                    'status' => 'success',
                    'fixed-slots' => $openSlots->sortBy('slotId')->values()
                ]);
            }

            // reject all $openSlots where the id is in $bookedSlotsWithStudentDetails
            $openSlots = $openSlots->reject(function ($item) use (
                $bookedSlotsWithStudentDetails
            ) {
                return $bookedSlotsWithStudentDetails->contains(
                    $item['slotId']
                );
            });

            $allSlots = $bookedSlotsWithStudentDetails->merge($openSlots);

            return response()->json([
                'status' => 'success',
                'fixed-slots' => $allSlots
                    ->sortBy('slotId')
                    ->unique('slotId')
                    ->values()
            ]);
        }

        $slots = PerformanceCoachSlot::query()->get();
        $ranges = PerformanceCoachRange::query()->get();

        return response()->json([
            'status' => 'success',
            'fixed-slots' => $slots->map(function ($item) {
                return [
                    'slotId' => $item['id'],
                    'start-time' =>
                        Carbon::make($item['start_time'])->format('H:i') .
                        ' hrs',
                    'end_time' =>
                        Carbon::make($item['end_time'])->format('H:i') . ' hrs',
                    'availability' => null
                ];
            }),
            'range-slots' => $ranges->map(function ($item) {
                return [
                    'rangeId' => $item['id'],
                    'rangeText' => $item['range_time'],
                    'slot' =>
                        Carbon::make($item['range_time'])->format('H') . ' hrs'
                ];
            })
        ]);
    }
}

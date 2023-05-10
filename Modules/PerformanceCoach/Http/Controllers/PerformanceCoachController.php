<?php

namespace Modules\PerformanceCoach\Http\Controllers;

use App\Models\User;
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
     * @return AnonymousResourceCollection
     */
    public function coach_list_details(): AnonymousResourceCollection
    {
        $requestData = request()->all();
        Validator::make($requestData, [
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
                        ceil(formatDiffInDays($diffInDays) / 7)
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
            $this->coachRepository->allWithSearch(
                ['*'],
                [
                    'pcAllocatedCalls',
                    'pcAllocatedCalls.student' => function ($query) {
                        $query->select(['id', 'status']);
                    }
                ],
                $rows
            )
        )->additional([
            'meta' => [
                'totalData' => $this->coachRepository->allWithSearchWithOutPaginationCount(),
                'range' => $this->calculateRangeForCursors($rows),
                'optimalAllocation' => [
                    'call' => $calculatedCallsCount ?? null,
                    'student' => $calculatedStudentsCount ?? null
                ]
            ]
        ]);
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
                    Carbon::make($item['start_time'])->format('h:i A') . ' IST',
                'end_time' =>
                    Carbon::make($item['end_time'])->format('h:i A') . ' IST',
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
                        Carbon::make($item['start_time'])->format('h:i A') .
                        ' IST',
                    'end_time' =>
                        Carbon::make($item['end_time'])->format('h:i A') .
                        ' IST',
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
                        Carbon::make($item['start_time'])->format('h:i A') .
                        ' IST',
                    'end_time' =>
                        Carbon::make($item['end_time'])->format('h:i A') .
                        ' IST',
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
                            Carbon::make($item['start_time'])->format('h:i A') .
                            ' IST',
                        'end_time' =>
                            Carbon::make($item['end_time'])->format('h:i A') .
                            ' IST',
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
                        Carbon::make($item['start_time'])->format('h:i A') .
                        ' IST',
                    'end_time' =>
                        Carbon::make($item['end_time'])->format('h:i A') .
                        ' IST',
                    'availability' => null
                ];
            }),
            'range-slots' => $ranges->map(function ($item) {
                return [
                    'rangeId' => $item['id'],
                    'rangeText' => $item['range_time'],
                    'slot' => Carbon::make($item['range_time'])->format('H')
                ];
            })
        ]);
    }
}

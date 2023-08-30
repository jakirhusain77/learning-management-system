<?php

namespace Modules\PerformanceCoach\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Modules\PerformanceCoach\Emails\PerformanceCoachCallUpdatedEmail;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallScheduleSlots;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachCallResource;
use Modules\PerformanceCoach\Http\Resources\StudentCallHistoryResource;
use Modules\PerformanceCoach\Http\Traits\PerformanceCoachCallAnalysisTrait;
use Modules\PerformanceCoach\Repositories\Interfaces\PerformanceCoachCallRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Interfaces\StudentForPerformanceCoachRepositoryInterface;
use Modules\Student\Entities\Student;

class PerformanceCoachCallScheduleController extends Controller
{
    use PerformanceCoachCallAnalysisTrait;

    public function __construct(
        protected PerformanceCoachCallRepositoryInterface $performanceCoachCallRepository,
        protected StudentForPerformanceCoachRepositoryInterface $performanceCoachRepository
    ) {
    }

    /**
     * @param User $user
     * @return AnonymousResourceCollection
     */
    public function show(User $user): mixed
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $data = $this->performanceCoachCallRepository->allWithSearchForDetails(
            $user->id,
            relations: [
                'student.performanceCoachStartAndPause',
                'student.enrollments',
                'student.enrollments.batchAssigner',
                'student.enrollments.course',
                'student.enrollments.batch',
                'student.enrollments.package',
                'student.performanceCoach.user',
                'callOutcome',
                'category',
                'performanceCoach',
                'slots',
                'student.performanceCoachCalls'
            ],
            count: $rows
        );
        return PerformanceCoachCallResource::collection($data)->additional([
            'meta' => [
                'pcName' => $user->full_name,
                'allAllocation' => $this->performanceCoachRepository->allWithSearchForDetailsWithOutPaginationCount(
                    $user->id
                ),
                'currentAllocation' => $this->performanceCoachRepository->allWithSearchForDetailsWithOutPaginationCurrentAllocationCount(
                    $user->id
                ),
                'pauseAllocation' => $this->performanceCoachRepository->allWithSearchForDetailsWithOutPaginationPauseAllocationCount(
                    $user->id
                ),
                'onSchedule' => PerformanceCoachCallSchedule::query()
                    ->searchAndFilter(request()?->all())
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
                            ->where('performance_coach_id', '=', $user->id)
                            ->whereNotNull('call_initiated_on')
                            ->whereColumn(
                                'overdue_on',
                                '>=',
                                'call_initiated_on'
                            )
                    )
                    ->count(),
                'missed' => PerformanceCoachCallSchedule::query()
                    ->searchAndFilter(request()?->all())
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
                            ->where('performance_coach_id', '=', $user->id)
                            ->whereNull('call_initiated_on')
                            ->where('overdue_on', '<', today()->format('Y-m-d'))
                    )
                    ->count(),
                'slipped' => PerformanceCoachCallSchedule::query()
                    ->searchAndFilter(request()?->all())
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
                            ->where('performance_coach_id', '=', $user->id)
                            ->whereNotNull('call_initiated_on')
                            ->whereColumn(
                                'overdue_on',
                                '<',
                                'call_initiated_on'
                            )
                    )
                    ->count(),
                'upcoming' => PerformanceCoachCallSchedule::query()
                    ->searchAndFilter(request()?->all())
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
                            ->where('performance_coach_id', '=', $user->id)
                            ->whereNull('call_initiated_on')
                            ->where(
                                'overdue_on',
                                '>=',
                                today()->format('Y-m-d')
                            )
                    )
                    ->upcomingWeekCalls(\request()->all())
                    ->count(),
                'range' => rangeForPagination($data)
            ]
        ]);
    }

    /**
     * @param int $performanceCoachId ,
     * @param int $rows
     * @return array
     */
    public function calculateRangeForCursorForDetail(
        int $performanceCoachId,
        int $rows
    ): array {
        $totalRecordsCount = $this->performanceCoachCallRepository->allWithSearchForDetailsWithOutPaginationCount(
            $performanceCoachId
        );
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->performanceCoachCallRepository->allWithSearchForDetailsCountWithNextPageCursor(
                    $cursor->id,
                    $performanceCoachId,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->performanceCoachCallRepository->allWithSearchForDetailsCountWithPreviousPageCursor(
                $cursor->id,
                $performanceCoachId,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

    /**
     * @param int $studentID ,
     * @param int $rows
     * @return array
     */
    public function calculateRangeForCursorForStudentCallHistory(
        int $studentID,
        int $rows
    ): array {
        $totalRecordsCount = PerformanceCoachCallSchedule::filterAndSearchForStudentCallHistory(
            request()?->all(),
            $studentID
        )->count();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = PerformanceCoachCallSchedule::filterAndSearchForStudentCallHistory(
                    request()?->all(),
                    $studentID
                )
                    ->where('id', '>=', $cursor->id)
                    ->count();
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = PerformanceCoachCallSchedule::filterAndSearchForStudentCallHistory(
                request()?->all(),
                $studentID
            )
                ->where('id', '<=', $cursor->id)
                ->count();
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

    /**
     * @param int $studentID
     * @param string $callType
     * @return AnonymousResourceCollection
     */
    public function studentCallHistory(
        int $studentID,
        string $callType
    ): AnonymousResourceCollection {
        $request = request();
        $request->request->add(['callType' => $callType]);
        $rows = request('rows') ?? 15;

        $data = PerformanceCoachCallSchedule::query()
            ->filterAndSearchForStudentCallHistory($request->all(), $studentID)
            ->with([
                'student.enrollments',
                'student.enrollments.batchAssigner',
                'student.enrollments.course',
                'student.enrollments.batch',
                'student.enrollments.package',
                'performanceCoach',
                'callOutcome',
                'category',
                'slots'
            ])
            ->withCount('slots as total_slot')
            ->orderBy('overdue_on')
            ->orderBy(
                Student::select('full_name')->whereColumn(
                    'students.id',
                    'performance_coach_call_schedules.student_id'
                )
            )
            ->paginate($rows, ['*'], 'cursor');
        return StudentCallHistoryResource::collection($data)->additional([
            'meta' => [
                'allCalls' => PerformanceCoachCallSchedule::query()
                    ->isPcAndStudentActive($studentID)
                    ->searchAndFilter(request()?->all())
                    ->count(),
                'onSchedule' => PerformanceCoachCallSchedule::query()
                    ->isPcAndStudentActive($studentID)
                    ->OnSchedule()
                    ->searchAndFilter(request()?->all())
                    ->count(),
                'missed' => PerformanceCoachCallSchedule::query()
                    ->where(
                        fn(Builder $query) => $query
                            ->isPcAndStudentActive($studentID)
                            ->missedCall()
                    )
                    ->searchAndFilter(request()?->all())
                    ->count(),
                'slipped' => PerformanceCoachCallSchedule::query()
                    ->where(
                        fn(Builder $query) => $query
                            ->isPcAndStudentActive($studentID)
                            ->slippedCall()
                    )
                    ->searchAndFilter(request()?->all())
                    ->count(),
                'upcoming' => PerformanceCoachCallSchedule::query()
                    ->where(
                        fn(Builder $query) => $query
                            ->isPcAndStudentActive($studentID)
                            ->upcomingCall()
                    )
                    ->searchAndFilter(request()?->all())
                    ->upcomingWeekCalls(request()?->all())
                    ->count(),
                'range' => rangeForPagination($data)
            ]
        ]);
    }

    public function checkConflictSchedule(Request $request): JsonResponse
    {
        $request->validate([
            'startDate' => [
                'required',
                'date',
                'date_format:Y-m-d',
                'before_or_equal:endDate'
            ],
            'endDate' => [
                'required',
                'date',
                'date_format:Y-m-d',
                'after_or_equal:startDate'
            ],
            'slotId' => ['array', 'required'],
            'slotId.*' => [
                'required',
                'exists:performance_coach_slots,id',
                'integer'
            ]
        ]);

        $callCount = PerformanceCoachCallSchedule::query()
            ->where(function (builder $builder) use ($request) {
                $builder
                    ->whereHas('slots', function (Builder $builder) use (
                        $request
                    ) {
                        $builder->whereIn(
                            'performance_coach_slots.id',
                            $request['slotId']
                        );
                    })
                    ->where('performance_coach_id', auth()->user()->id)
                    ->where('overdue_on', '>=', $request->startDate)
                    ->where('overdue_on', '<=', $request->endDate);
            })
            ->count();

        if ($callCount > 0) {
            return apiResponse([], 'conflict', 'error', 409);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Availability updated successfully'
        ]);
    }

    /**
     * @param $pcId
     * @param $startDate
     * @param $endDate
     * @param $slotId
     * @return void
     */
    private function markUnAvailability(
        $pcId,
        $startDate,
        $endDate,
        $slotId
    ): void {
        PerformanceCoachBlockSlot::query()->create([
            'performance_coach_id' => $pcId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'slot_id' => $slotId
        ]);
    }

    public function markUnavailable(Request $request): JsonResponse
    {
        $request->validate([
            'startDate' => [
                'required',
                'date',
                'date_format:Y-m-d',
                'before_or_equal:endDate'
            ],
            'endDate' => [
                'required',
                'date',
                'date_format:Y-m-d',
                'after_or_equal:startDate'
            ],
            'slotId' => ['array', 'required'],
            'slotId.*' => [
                'required',
                'exists:performance_coach_slots,id',
                'integer'
            ]
        ]);

        $performanceCoachId = auth()->user()->id;
        foreach ($request->slotId as $slot) {
            $blockedSlots = PerformanceCoachBlockSlot::query()
                ->where(function (builder $builder) use (
                    $performanceCoachId,
                    $slot,
                    $request
                ) {
                    $builder
                        ->where('performance_coach_id', $performanceCoachId)
                        ->where('slot_id', $slot);
                })
                ->get();

            if ($blockedSlots->count() > 0) {
                $endingBlockedSlot = $blockedSlots
                    ->filter(function ($slot) use ($request) {
                        return $slot['end_date'] == $request->startDate ||
                            $slot['end_date'] ==
                                Carbon::parse($request->startDate)
                                    ->subDay()
                                    ->format('Y-m-d');
                    })
                    ->first();

                $startingBlockedSlot = $blockedSlots
                    ->filter(function ($slot) use ($request) {
                        return $slot['start_date'] == $request->endDate ||
                            $slot['start_date'] ==
                                Carbon::parse($request->endDate)
                                    ->addDay()
                                    ->format('Y-m-d');
                    })
                    ->first();

                if ($endingBlockedSlot && $startingBlockedSlot) {
                    $this->markUnAvailability(
                        auth()->user()->id,
                        $endingBlockedSlot->start_date,
                        $startingBlockedSlot->end_date,
                        $slot
                    );

                    $endingBlockedSlot->delete();
                    $startingBlockedSlot->delete();
                    continue;
                }

                if (
                    $this->updateWhenEndDateIsAvailableAsStartDate(
                        $blockedSlots,
                        $request,
                        $performanceCoachId,
                        $slot
                    )
                ) {
                    continue;
                }

                if (
                    $this->updateWhenStartDateIsAvailableAsEndDate(
                        $blockedSlots,
                        $request
                    )
                ) {
                    continue;
                }

                if (
                    $this->updateWhenStartDateIsAvailableInBetweenRecords(
                        $blockedSlots,
                        $request
                    )
                ) {
                    continue;
                }

                if (
                    $this->updateWhenStartDateAndEndDateAreAtTheEnds(
                        $blockedSlots,
                        $request,
                        $performanceCoachId,
                        $slot
                    )
                ) {
                    continue;
                }
            }

            $this->markUnAvailability(
                auth()->user()->id,
                $request->startDate,
                $request->endDate,
                $slot
            );
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Availability updated successfully'
        ]);
    }

    public function markAvailable(Request $request, int $slot)
    {
        $request->validate([
            'date' => ['required', 'date', 'date_format:Y-m-d']
        ]);

        // get the performance coach ID and slot ID from the request
        $performanceCoachId = auth()->user()->id;

        // get the date to unblock the slot for
        $unblockDate = $request['date'];

        // find the block slot record that matches the performance coach, slot ID, and contains the unblock date
        $blockSlot = PerformanceCoachBlockSlot::query()
            ->where('performance_coach_id', $performanceCoachId)
            ->where('slot_id', $slot)
            ->whereRaw('? BETWEEN start_date AND end_date', [$unblockDate])
            ->first();

        if ($blockSlot) {
            if (
                $blockSlot->start_date === $request['date'] &&
                $blockSlot->end_date == $request['date']
            ) {
                $blockSlot->delete();
                return response()->json([
                    'status' => 'success',
                    'message' => 'Availability updated successfully'
                ]);
            }

            if ($blockSlot->start_date === $request['date']) {
                $blockSlot->start_date = Carbon::make($request['date'])
                    ->addDay()
                    ->format('Y-m-d');
                $blockSlot->save();
            } else {
                if ($blockSlot->end_date !== $request['date']) {
                    PerformanceCoachBlockSlot::query()->create([
                        'performance_coach_id' =>
                            $blockSlot->performance_coach_id,
                        'start_date' => Carbon::make($request['date'])
                            ->addDay()
                            ->format('Y-m-d'),
                        'end_date' => $blockSlot->end_date,
                        'slot_id' => $slot
                    ]);
                }

                $blockSlot->end_date = Carbon::make($request['date'])
                    ->subDay()
                    ->format('Y-m-d');
                $blockSlot->save();
            }
        }
        return response()->json([
            'status' => 'success',
            'message' => 'Availability updated successfully'
        ]);
    }

    public function updateBookSlot(
        Request $request,
        PerformanceCoachCallSchedule $performanceCoachCallSchedule
    ): JsonResponse {
        $request->validate([
            'callDate' => ['required', 'date', 'date_format:Y-m-d'],
            'comment' => ['nullable', 'string'],
            'slotId' => ['array', 'required_without:rangeId'],
            'slotId.*' => [
                'required_without:rangeId',
                'exists:performance_coach_slots,id',
                'integer'
            ]
        ]);

        if (
            ($performanceCoachCallSchedule->type ===
                PerformanceCoachCallSchedule::TYPE_MONTHLY ||
                $performanceCoachCallSchedule->type ===
                    PerformanceCoachCallSchedule::TYPE_WEEKLY) &&
            !Carbon::make($request->callDate)->isBetween(
                Carbon::make($performanceCoachCallSchedule->due_on),
                Carbon::make(
                    !is_null($performanceCoachCallSchedule->booked_call)
                        ? $performanceCoachCallSchedule->booked_call
                        : $performanceCoachCallSchedule->overdue_on
                )
            )
        ) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' =>
                        'Cannot schedule weekly or monthly out of the range.'
                ],
                422
            );
        }

        // check if the count is less than or equal to 8
        $slotsCount = count($request['slotId']);
        if ($slotsCount > 8) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Can not book more then 8 slots together.'
                ],
                409
            );
        }

        // sort the array in ascending order
        $slots = $request['slotId'];
        sort($slots);

        // loop through the array and check if the values are consecutive
        for ($i = 0; $i < $slotsCount - 1; $i++) {
            if ($slots[$i + 1] - $slots[$i] != 1) {
                return response()->json(
                    [
                        'status' => 'error',
                        'message' =>
                            'You can only book consecutive slots in a group.'
                    ],
                    409
                );
            }
        }

        DB::transaction(function () use (
            $slots,
            $request,
            $performanceCoachCallSchedule
        ) {
            $slotsCountBeforeUpdate = PerformanceCoachCallScheduleSlots::query()
                ->where('call_id', $performanceCoachCallSchedule->id)
                ->count();

            PerformanceCoachCallScheduleSlots::query()
                ->where('call_id', $performanceCoachCallSchedule->id)
                ->delete();

            if (!is_null($performanceCoachCallSchedule->booked_call)) {
                $performanceCoachCallSchedule->update([
                    'overdue_on' => $request->callDate,
                    'slot_updated_by' => PerformanceCoachCallSchedule::PC
                ]);
            } else {
                $bookedCall = $performanceCoachCallSchedule->overdue_on;
                $performanceCoachCallSchedule->update([
                    'overdue_on' => $request->callDate,
                    'booked_call' => $bookedCall,
                    'slot_updated_by' => PerformanceCoachCallSchedule::PC
                ]);
            }

            $collection = collect($slots)
                ->map(function ($item) use ($performanceCoachCallSchedule) {
                    return [
                        'call_id' => $performanceCoachCallSchedule->id,
                        'slot_id' => $item,
                        'created_at' => now(),
                        'updated_at' => now()
                    ];
                })
                ->toArray();
            PerformanceCoachCallScheduleSlots::query()->insert($collection);

            $performanceCoachCallSchedule = $performanceCoachCallSchedule->fresh();

            $performanceCoach = $performanceCoachCallSchedule->performanceCoach;
            // Mail::to($performanceCoachCallSchedule->student->email)->queue(
            //     new PerformanceCoachCallUpdatedEmail(
            //         $performanceCoach,
            //         $performanceCoachCallSchedule->student,
            //         Carbon::make($request->callDate)->format('Y-m-d') .
            //             ' ' .
            //             Carbon::make(
            //                 $performanceCoachCallSchedule->slots->first()
            //                     ?->start_time
            //             )->format('h:i A') .
            //             ' IST - ' .
            //             Carbon::make(
            //                 $performanceCoachCallSchedule->slots->last()
            //                     ?->end_time
            //             )->format('h:i A') .
            //             ' IST',
            //         $slotsCountBeforeUpdate
            //     )
            // );
        });

        activity('performance coach re-scheduled history')
            ->causedBy(auth('student')->user())
            ->on($performanceCoachCallSchedule)
            ->event('call re-scheduled')
            ->withProperty(
                'bookSlotOn',
                $request->callDate .
                    ' ' .
                    getBookingTime(
                        $performanceCoachCallSchedule->slots,
                        $performanceCoachCallSchedule->range
                    )
            )
            ->withProperty('type', 'scheduled')
            ->log(
                $request->comment ??
                    'Preferred date time selected by Performance Coach.'
            );

        return response()->json([
            'status' => 'success',
            'message' => 'Slot updated successfully'
        ]);
    }

    public function scheduleSlotsDates()
    {
        $pcId = request()->has('pcId') ? request('pcId') : auth()->user()->id;

        $calls = PerformanceCoachCallSchedule::query()
            ->select(['overdue_on', 'id'])
            ->where(function (Builder $builder) use ($pcId) {
                $builder
                    ->where('performance_coach_id', $pcId)
                    ->whereHas('slots')
                    ->when(!is_null(\request('studentId')), function (
                        Builder $query
                    ) {
                        $query->where('student_id', \request('studentId'));
                    })
                    ->when(!is_null(\request('stDate')), function (
                        Builder $query
                    ) {
                        $query->whereDate(
                            'overdue_on',
                            '>=',
                            Carbon::make(request('stDate'))->format('Y-m-d')
                        );
                    })
                    ->when(
                        !is_null(\request('stDate')) &&
                            !is_null(\request('endDate')),
                        function (Builder $query) {
                            $query
                                ->whereDate(
                                    'overdue_on',
                                    '>=',
                                    Carbon::make(request('stDate'))->format(
                                        'Y-m-d'
                                    )
                                )
                                ->whereDate(
                                    'overdue_on',
                                    '<=',
                                    Carbon::make(request('endDate'))->format(
                                        'Y-m-d'
                                    )
                                );
                        }
                    );
            })
            ->orWhere(function (Builder $builder) use ($pcId) {
                $builder
                    ->where('performance_coach_id', $pcId)
                    ->whereNotNull('range_id')
                    ->when(!is_null(\request('studentId')), function (
                        Builder $query
                    ) {
                        $query->where('student_id', \request('studentId'));
                    })
                    ->when(!is_null(\request('stDate')), function (
                        Builder $query
                    ) {
                        $query->whereDate(
                            'overdue_on',
                            '>=',
                            Carbon::make(request('stDate'))->format('Y-m-d')
                        );
                    })
                    ->when(
                        !is_null(\request('stDate')) &&
                            !is_null(\request('endDate')),
                        function (Builder $query) {
                            $query
                                ->whereDate(
                                    'overdue_on',
                                    '>=',
                                    Carbon::make(request('stDate'))->format(
                                        'Y-m-d'
                                    )
                                )
                                ->whereDate(
                                    'overdue_on',
                                    '<=',
                                    Carbon::make(request('endDate'))->format(
                                        'Y-m-d'
                                    )
                                );
                        }
                    );
            })
            ->get();

        // check if this user has an  email in the other system
        $otherSystemEmail = request()->has('pcId')
            ? User::query()->find(request('pcId'))?->emails
                ->where('domain', env('OTHER_APP_DOMAIN_NAME'))
                ->first()?->email
            : auth()
                ->user()
                ->emails->where('domain', env('OTHER_APP_DOMAIN_NAME'))
                ->first()?->email;

        if (is_null($otherSystemEmail)) {
            $bookedSlotsDatesFromOtherSystem = collect([]);
        } else {
            $bookedSlotsDatesFromOtherSystem = $this->getBookedSlotsDatesFromOtherSystem(
                $otherSystemEmail,
                request('stDate'),
                request('endDate')
            );
        }

        $localDates = $calls->unique('overdue_on')->pluck('overdue_on');

        // check if the booked slots dates from the other system is not empty the merge the local dates with the booked slots dates from the other system
        if (!$bookedSlotsDatesFromOtherSystem->isEmpty()) {
            $localDates = $localDates->merge($bookedSlotsDatesFromOtherSystem);
        }

        return response()->json([
            'status' => 'success',
            'data' => $localDates
                ->unique()
                ->sort()
                ->values()
        ]);
    }

    public function getBookedSlotsDatesFromOtherSystem(
        $otherSystemEmail,
        $startDate = null,
        $endDate = null
    ): Collection {
        // make a http get request to the /api/v1/performance-coach/slots/booked/dates api
        // with HTTP facade on the other system
        $response = Http::get(
            env('OTHER_APP_URL') .
                '/api/v1/performance-coach/slots/booked/dates',
            [
                'email' => $otherSystemEmail,
                'stDate' => $startDate,
                'endDate' => $endDate
            ]
        );

        // check if the request response is 200 get the booked slots from the response
        if ($response->status() === 200) {
            $bookedSlotsDatesFromOtherSystem = collect(
                $response->json()['data']
            );
        } else {
            $bookedSlotsDatesFromOtherSystem = collect([]);
        }

        return $bookedSlotsDatesFromOtherSystem;
    }

    private function updateWhenStartDateIsAvailableAsEndDate(
        \Illuminate\Database\Eloquent\Collection $blockedSlots,
        Request $request
    ): bool {
        $blockedSlot = $blockedSlots
            ->filter(function ($slot) use ($request) {
                return $slot['end_date'] == $request->startDate ||
                    $slot['end_date'] ==
                        Carbon::parse($request->startDate)
                            ->subDay()
                            ->format('Y-m-d');
            })
            ->first();

        if ($blockedSlot) {
            if (
                Carbon::parse($blockedSlots->first()->end_date)->lt(
                    Carbon::parse($request->endDate)
                )
            ) {
                $blockedSlots
                    ->first()
                    ->update(['end_date' => $request->endDate]);
            }
            return true;
        }

        return false;
    }

    private function updateWhenEndDateIsAvailableAsStartDate(
        \Illuminate\Database\Eloquent\Collection $blockedSlots,
        Request $request,
        $performanceCoachId,
        $slotId
    ): bool {
        $blockedSlot = $blockedSlots
            ->filter(function ($slot) use ($request) {
                return $slot['start_date'] == $request->endDate ||
                    $slot['start_date'] ==
                        Carbon::parse($request->endDate)
                            ->subDay()
                            ->format('Y-m-d');
            })
            ->first();

        if ($blockedSlot) {
            PerformanceCoachBlockSlot::query()
                ->where('slot_id', $slotId)
                ->where('performance_coach_id', $performanceCoachId)
                ->where('end_date', $request->endDate)
                ->delete();

            $this->markUnAvailability(
                $performanceCoachId,
                $request->startDate,
                $blockedSlot['end_date'],
                $slotId
            );
            return true;
        }

        return false;
    }

    private function updateWhenStartDateIsAvailableInBetweenRecords(
        \Illuminate\Database\Eloquent\Collection $blockedSlots,
        Request $request
    ) {
        $blockedSlot = $blockedSlots
            ->filter(function ($slot) use ($request) {
                return ($slot['start_date'] <= $request->startDate &&
                    $slot['end_date'] >= $request->startDate) ||
                    ($slot['start_date'] <= $request->endDate &&
                        $slot['end_date'] >= $request->endDate);
            })
            ->first();

        if ($blockedSlot) {
            if (
                Carbon::parse($blockedSlots->first()->end_date)->lt(
                    Carbon::parse($request->endDate)
                )
            ) {
                $blockedSlots
                    ->first()
                    ->update(['end_date' => $request->endDate]);
            }

            // if the blocked slot start date is greater than the request start date then update the blocked slot start date to the request start date
            if (
                Carbon::parse($blockedSlots->first()->start_date)->gt(
                    Carbon::parse($request->startDate)
                )
            ) {
                $blockedSlots
                    ->first()
                    ->update(['start_date' => $request->startDate]);
            }

            return true;
        }

        return false;
    }

    private function updateWhenStartDateAndEndDateAreAtTheEnds(
        \Illuminate\Database\Eloquent\Collection $blockedSlots,
        Request $request,
        $performanceCoachId,
        $slotId
    ) {
        $blockedSlot = $blockedSlots
            ->where('slot_id', $slotId)
            ->where('performance_coach_id', $performanceCoachId)
            ->filter(function ($slot) use ($request) {
                return $slot['start_date'] >= $request->startDate &&
                    $slot['end_date'] <= $request->endDate;
            })
            ->first();

        if ($blockedSlot) {
            $blockedSlots->first()->update([
                'start_date' => $request->startDate,
                'end_date' => $request->endDate
            ]);

            return true;
        }

        return false;
    }
    
}

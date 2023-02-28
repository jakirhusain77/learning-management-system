<?php

namespace Modules\StudentPerformanceCoach\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachRange;
use Modules\PerformanceCoach\Entities\PerformanceCoachSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\StudentPerformanceCoach\Http\Resources\CallLogResource;
use Modules\StudentPerformanceCoach\Http\Resources\StudentCallHistoryResourcePC;
use Spatie\Activitylog\Models\Activity;

class StudentPerformanceCoachController extends Controller
{
    /**
     * @param string $callType
     * @return AnonymousResourceCollection
     */
    public function studentCallHistory(
        string $callType
    ): AnonymousResourceCollection {
        $request = request();
        $request->request->add(['callType' => $callType]);
        $rows = request('rows') ?? 15;
        $studentID = auth()->user()->id;

        $data = PerformanceCoachCallSchedule::query()
            ->filterAndSearchForStudentCallHistory($request->all(), $studentID)
            ->with([
                'student',
                'performanceCoach',
                'callOutcome',
                'category',
                'suspended_category',
                'slot'
            ])
            ->withCount(['studentCsatForm as csat_count'])
            ->paginate($rows, ['*'], 'cursor');
        return StudentCallHistoryResourcePC::collection($data)->additional([
            'meta' => [
                'allCalls' => PerformanceCoachCallSchedule::query()
                    ->isPcAndStudentActive($studentID)
                    ->searchAndFilter(request()?->all())
                    ->filterWithCategoryAndSuspension(request()->all())
                    ->count(),
                'onSchedule' => PerformanceCoachCallSchedule::query()
                    ->isPcAndStudentActive($studentID)
                    ->OnSchedule()
                    ->searchAndFilter(request()?->all())
                    ->filterWithCategoryAndSuspension(request()->all())
                    ->count(),
                'missed' => PerformanceCoachCallSchedule::query()
                    ->where(
                        fn(Builder $query) => $query
                            ->isPcAndStudentActive($studentID)
                            ->missedCall()
                    )
                    ->searchAndFilter(request()?->all())
                    ->filterWithCategoryAndSuspension(request()->all())
                    ->count(),
                'slipped' => PerformanceCoachCallSchedule::query()
                    ->where(
                        fn(Builder $query) => $query
                            ->isPcAndStudentActive($studentID)
                            ->slippedCall()
                    )
                    ->searchAndFilter(request()?->all())
                    ->filterWithCategoryAndSuspension(request()->all())
                    ->count(),
                'upcoming' => PerformanceCoachCallSchedule::query()
                    ->where(
                        fn(Builder $query) => $query
                            ->isPcAndStudentActive($studentID)
                            ->upcomingCall()
                    )
                    ->searchAndFilter(request()?->all())
                    ->filterWithCategoryAndSuspension(request()->all())
                    ->count(),
                'currentPc' => auth()->user()->performanceCoach?->user
                    ?->full_name,
                'current' => 1,
                'perPage' => $rows,
                'range' => rangeForPagination($data)
            ]
        ]);
    }

    public function schedule_log($callId)
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $columns = ['*'];
        $paginator = Activity::query()
            ->where(
                'subject_type',
                '=',
                'Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedules'
            )
            ->where('subject_id', '=', $callId)
            // ->where(function ($query) use ($id) {
            //     $query
            //         ->where(function ($query) use ($id) {
            //             $query
            //                 ->where('causer_id', '=', $id)
            //                 ->where(
            //                     'causer_type',
            //                     '=',
            //                     'Modules\Student\Entities\Student'
            //                 );
            //         })
            //         ->orWhere(function ($query) use ($id) {
            //             $query
            //                 ->where('subject_id', '=', $id)
            //                 ->where(
            //                     'subject_type',
            //                     '=',
            //                     'Modules\Student\Entities\Student'
            //                 );
            //         });
            // })
            ->orderBy('id', 'DESC')
            ->get();
        return [
            'status' => 'success',
            'fixed_slots' => CallLogResource::collection($paginator)
        ];
    }

    /**
     * @param $callId
     * @param Request $request
     * @return JsonResponse
     */
    public function shareFeedback($callId, Request $request)
    {
        $user = auth()->user();
        $request->validate([
            'rating' => ['required'],
            'desc' => ['required']
        ]);

        $call = PerformanceCoachCallSchedule::query()
            ->where('id', $callId)
            ->with(['callOutcome'])
            ->first();

        if ($call?->student_id !== auth()->user()->id) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Unauthorized to do this action',
                    'data' => null
                ],
                422
            );
        }

        if (!$call?->callOutcome) {
            return apiResponse([], 'Call outcome not found.', 'error', 403);
        } else {
            if ($call?->callOutcome->feedback_rating) {
                return apiResponse([], 'Rating Already Added', 'error', 403);
            }
            activity()
                ->on($user)
                ->by($user)
                ->withProperties([
                    'name' => $user->full_name,
                    'email' => $user->email,
                    'rating' => $request->input('rating'),
                    'description' => $request->input('description')
                ])
                ->event('Rating Added')
                ->log('Call Rating Added By Student');
            $call?->callOutcome->update([
                'feedback_rating' => $request->input('rating'),
                'feedback_description' => $request->input('desc')
            ]);
        }

        return apiResponse(
            'success',
            'Rating Added Successfully',
            'success',
            200
        );
    }

    public function issueReport($callId, Request $request)
    {
        $user = auth()->user();
        $request->validate([
            'reason' => ['required'],
            'comment' => ['required']
        ]);

        $call = PerformanceCoachCallSchedule::query()
            ->where('id', $callId)
            ->first();

        if ($call?->student_id !== auth()->user()->id) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Unauthorized to do this action',
                    'data' => null
                ],
                422
            );
        }

        if ($call?->issue_reason) {
            return apiResponse([], 'Issue Already Reported', 'error', 403);
        } else {
            activity()
                ->on($user)
                ->by($user)
                ->withProperties([
                    'name' => $user->full_name,
                    'email' => $user->email,
                    'issue_reason' => $request->input('reason'),
                    'issue_comment' => $request->input('comment')
                ])
                ->event('Issue Added')
                ->log('Call Issue Added By Student');
            $call?->update([
                'issue_reason' => $request->input('reason'),
                'issue_comment' => $request->input('comment')
            ]);
        }

        return apiResponse(
            'success',
            'Issue Reported Successfully',
            'success',
            200
        );
    }

    public function getCallDate()
    {
        $studentID = auth()->user()->id;

        $call = PerformanceCoachCallSchedule::query()
            ->where('student_id', $studentID)
            ->select('due_on', 'overdue_on')
            ->get();
        $dates = [];
        if (!is_null($call)) {
            foreach ($call as $value) {
                array_push($dates, $value->due_on);
                array_push($dates, $value->overdue_on);
            }
        }
        $report_starting_date = date(min($dates));
        $report_ending_date = date(max($dates));
        $report_starting_date1 = date(
            'Y-m-d',
            strtotime($report_starting_date . '-1 day')
        );
        while (
            strtotime($report_starting_date1) < strtotime($report_ending_date)
        ) {
            $report_starting_date1 = date(
                'Y-m-d',
                strtotime($report_starting_date1 . '+1 day')
            );
            $dates[] = $report_starting_date1;
        }
        return [
            'status' => 'success',
            'data' => $dates
        ];
    }

    public function bookSlot(Request $request): JsonResponse
    {
        $student = auth('student')->user();

        $request->validate([
            'callDate' => ['required', 'date', 'date_format:Y-m-d'],
            'slotId' => [
                'required_without:rangeId',
                'exists:performance_coach_slots,id',
                'integer'
            ],
            'rangeId' => [
                'required_without:slotId',
                'exists:performance_coach_ranges,id',
                'integer'
            ]
        ]);

        $performanceCoachId = $student->performanceCoaches
            ->where('status', PerformanceCoachStudents::ACTIVE)
            ->first()?->performance_coach_id;

        if (!$performanceCoachId) {
            return apiResponse(
                [],
                'No active performance coach found for you.',
                'error',
                403
            );
        }

        //check if the student has a call already schedule with the same details
        if (
            $request->has('slotId') &&
            PerformanceCoachCallSchedule::query()
                ->where(function (Builder $builder) use ($request, $student) {
                    $builder
                        ->where('due_on', $request->callDate)
                        ->where('overdue_on', $request->callDate)
                        ->where('slot_id', $request->slotId);
                })
                ->count() > 0
        ) {
            return apiResponse(
                [],
                'Performance coach is already call schedule for this date and time slot',
                'error'
            );
        }

        PerformanceCoachCallSchedule::query()->create([
            'student_id' => $student->id,
            'performance_coach_id' => $performanceCoachId,
            'type' => PerformanceCoachCallSchedule::TYPE_STUDENT_BOOKED,
            'is_old_pc' => PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH,
            'due_on' => $request->callDate,
            'overdue_on' => $request->callDate,
            'slot_id' => $request->slotId ?? null,
            'range_id' => $request->rangeId ?? null
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully slot booked'
        ]);
    }

    public function updateBookSlot(
        Request $request,
        PerformanceCoachCallSchedule $performanceCoachCallSchedule
    ): JsonResponse {
        $request->validate([
            'callDate' => ['required', 'date', 'date_format:Y-m-d'],
            'comment' => ['nullable', 'string'],
            'slotId' => [
                'required_without:rangeId',
                'exists:performance_coach_slots,id',
                'integer'
            ],
            'rangeId' => [
                'required_without:slotId',
                'exists:performance_coach_ranges,id',
                'integer'
            ]
        ]);

        if (
            $performanceCoachCallSchedule->slot_updated_by ===
                PerformanceCoachCallSchedule::PC &&
            ($performanceCoachCallSchedule->type ===
                PerformanceCoachCallSchedule::TYPE_MONTHLY ||
                $performanceCoachCallSchedule->type ===
                    PerformanceCoachCallSchedule::TYPE_WEEKLY)
        ) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' =>
                        'Cannot update a weekly or monthly schedule calls'
                ],
                422
            );
        }

        if (!is_null($performanceCoachCallSchedule->booked_call)) {
            $performanceCoachCallSchedule->update([
                'overdue_on' => $request->callDate,
                'slot_id' => $request->slotId ?? null,
                'range_id' => $request->rangeId ?? null,
                'slot_updated_by' => PerformanceCoachCallSchedule::STUDENT
            ]);
        } else {
            $bookedCall = $performanceCoachCallSchedule->overdue_on;
            $performanceCoachCallSchedule->update([
                'overdue_on' => $request->callDate,
                'booked_call' => $bookedCall,
                'slot_id' => $request->slotId ?? null,
                'range_id' => $request->rangeId ?? null,
                'slot_updated_by' => PerformanceCoachCallSchedule::STUDENT
            ]);
        }

        if ($request->has('comment')) {
            activity('performance coach re-scheduled history')
                ->causedBy(auth('student')->user())
                ->on($performanceCoachCallSchedule)
                ->event('call re-scheduled')
                ->withProperty('bookSlotOn', now()->format('Y-m-d H:i:s'))
                ->log($request->comment);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Slot updated successfully'
        ]);
    }

    /**
     * @param string $date
     * @return JsonResponse
     */
    public function slotsIndex(string $date): JsonResponse
    {
        $validatedData = Validator::make(
            ['date' => $date],
            ['date' => ['required', 'date', 'date_format:Y-m-d']]
        )->validate();

        $currentTime = now()->format('H:i:00');

        $student = auth('student')
            ->user()
            ->load('performanceCoaches');

        $performanceCoachId = $student->performanceCoaches
            ->where('status', PerformanceCoachStudents::ACTIVE)
            ->first()?->performance_coach_id;

        if (
            Carbon::make($validatedData['date'])->equalTo(
                today()->format('Y-m-d')
            )
        ) {
            $slots = PerformanceCoachSlot::query()
                ->where('start_time', '>', $currentTime)
                ->get();
            $ranges = PerformanceCoachRange::query()
                ->where('range_time', '>', $currentTime)
                ->get();
        } else {
            $slots = PerformanceCoachSlot::all();
            $ranges = PerformanceCoachRange::all();
        }

        $performanceCoachBlockedSlot = PerformanceCoachBlockSlot::query()
            ->where('performance_coach_id', $performanceCoachId)
            ->whereDate('start_date', '>=', $date)
            ->where('end_date', '<=', $date)
            ->get()
            ->pluck('slot_id');

        $calls = PerformanceCoachCallSchedule::query()
            ->where('performance_coach_id', $performanceCoachId)
            ->whereNotNull('slot_id')
            ->select(['slot_id'])
            ->whereDate('overdue_on', $date)
            ->get()
            ->pluck('slot_id');

        return response()->json([
            'status' => 'success',
            'fixed-slots' => $slots->map(function ($item) use (
                $calls,
                $performanceCoachBlockedSlot
            ) {
                return [
                    'slotId' => $item['id'],
                    'start-time' => Carbon::make($item['start_time'])->format(
                        'H:i'
                    ),
                    'end_time' => Carbon::make($item['end_time'])->format(
                        'H:i'
                    ),
                    'availability' => $this->checkSlotAvailability(
                        $item,
                        $performanceCoachBlockedSlot,
                        $calls
                    )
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

    /**
     * @param string $date
     * @return JsonResponse
     */
    public function slotsIndex2(string $date): JsonResponse
    {
        $validatedData = Validator::make(
            ['date' => $date],
            ['date' => ['required', 'date', 'date_format:Y-m-d']]
        )->validate();

        $currentTime = now()->format('H:i:00');

        $performanceCoachId = User::query()
            ->where('id', auth()->user()->id)
            ->where('status', PerformanceCoachStudents::ACTIVE)
            ->first()?->id;

        if (
            Carbon::make($validatedData['date'])->equalTo(
                today()->format('Y-m-d')
            )
        ) {
            $slots = PerformanceCoachSlot::query()
                ->where('start_time', '>', $currentTime)
                ->get();
            $ranges = PerformanceCoachRange::query()
                ->where('range_time', '>', $currentTime)
                ->get();
        } else {
            $slots = PerformanceCoachSlot::all();
            $ranges = PerformanceCoachRange::all();
        }

        $performanceCoachBlockedSlot = PerformanceCoachBlockSlot::query()
            ->where('performance_coach_id', $performanceCoachId)
            ->whereDate('start_date', '>=', $date)
            ->where('end_date', '<=', $date)
            ->get()
            ->pluck('slot_id');

        $calls = PerformanceCoachCallSchedule::query()
            ->where('performance_coach_id', $performanceCoachId)
            ->whereNotNull('slot_id')
            ->select(['slot_id'])
            ->whereDate('overdue_on', $date)
            ->get()
            ->pluck('slot_id');

        return response()->json([
            'status' => 'success',
            'fixed-slots' => $slots->map(function ($item) use (
                $calls,
                $performanceCoachBlockedSlot
            ) {
                return [
                    'slotId' => $item['id'],
                    'start-time' => Carbon::make($item['start_time'])->format(
                        'H:i'
                    ),
                    'end_time' => Carbon::make($item['end_time'])->format(
                        'H:i'
                    ),
                    'availability' => $this->checkSlotAvailability(
                        $item,
                        $performanceCoachBlockedSlot,
                        $calls
                    )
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

    /**
     * @param string $date
     * @return JsonResponse
     */
    public function getSlotsAndRanges($stDate = null, $endDate = null): mixed
    {
        if (!is_null($stDate) && !is_null($endDate)) {
            $validatedData = Validator::make(
                ['stDate' => $stDate],
                ['stDate' => ['required', 'date', 'date_format:Y-m-d']],
                ['endDate' => $endDate],
                ['endDate' => ['required', 'date', 'date_format:Y-m-d']]
            )->validate();

            $currentTime = now()->format('H:i:00');

            $performanceCoachId = User::query()
                ->where('id', auth()->user()->id)
                ->where('status', PerformanceCoachStudents::ACTIVE)
                ->first()?->id;

            $slots = PerformanceCoachSlot::query()
                ->where('start_time', '>', $currentTime)
                ->get();

            $ranges = PerformanceCoachRange::query()
                ->where('range_time', '>', $currentTime)
                ->get();

            $performanceCoachBlockedSlot = PerformanceCoachBlockSlot::query()
                ->where('performance_coach_id', $performanceCoachId)
                ->whereDate('start_date', '>=', $endDate)
                ->where('end_date', '<=', $stDate)
                ->get()
                ->pluck('slot_id');

            $calls = PerformanceCoachCallSchedule::query()
                ->where('performance_coach_id', $performanceCoachId)
                ->whereNotNull('slot_id')
                ->select(['slot_id'])
                ->whereBetween('overdue_on', [$stDate, $endDate])
                ->get()
                ->pluck('slot_id');

            return response()->json([
                'status' => 'success',
                'fixed-slots' => $slots->map(function ($item) use (
                    $calls,
                    $performanceCoachBlockedSlot
                ) {
                    return [
                        'slotId' => $item['id'],
                        'start-time' => Carbon::make(
                            $item['start_time']
                        )->format('H:i'),
                        'end-time' => Carbon::make($item['end_time'])->format(
                            'H:i'
                        ),
                        'availability' => $this->checkSlotAvailability(
                            $item,
                            $performanceCoachBlockedSlot,
                            $calls
                        )
                    ];
                })
            ]);
        }
        $slots = PerformanceCoachSlot::query()->get();
        $ranges = PerformanceCoachRange::query()->get();

        return response()->json([
            'status' => 'success',
            'fixed-slots' => $slots->map(function ($item) {
                return [
                    'slotId' => $item['id'],
                    'start-time' => Carbon::make($item['start_time'])->format(
                        'H:i'
                    ),
                    'end_time' => Carbon::make($item['end_time'])->format(
                        'H:i'
                    ),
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

    private function checkSlotAvailability(
        $item,
        $performanceCoachBlockedSlot,
        $calls
    ) {
        if (in_array($item['id'], $performanceCoachBlockedSlot->toArray())) {
            return PerformanceCoachSlot::NOT_AVAILABLE;
        }

        if (in_array($item['id'], $calls->toArray())) {
            return PerformanceCoachSlot::BOOKED;
        }

        return PerformanceCoachSlot::OPEN;
    }
}

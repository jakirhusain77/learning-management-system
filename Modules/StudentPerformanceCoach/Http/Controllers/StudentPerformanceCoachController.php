<?php

namespace Modules\StudentPerformanceCoach\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Modules\PerformanceCoach\Emails\PerformanceCoachStudentBookOneOnOneEmail;
use Modules\PerformanceCoach\Emails\PerformanceCoachStudentCallUpdatedEmail;
use Modules\PerformanceCoach\Emails\PerformanceCoachStudentReportEmail;
use Modules\PerformanceCoach\Emails\PerformanceCoachStudentRequestForPauseEmail;
use Modules\PerformanceCoach\Emails\PerformanceCoachStudentRequestForResumeEmail;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallScheduleSlots;
use Modules\PerformanceCoach\Entities\PerformanceCoachRange;
use Modules\PerformanceCoach\Entities\PerformanceCoachSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudentReport;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\Student\Entities\Student;
use Modules\Student\Entities\StudentWeekDayAvailability;
use Modules\StudentPerformanceCoach\Http\Resources\CallLogResource;
use Modules\StudentPerformanceCoach\Http\Resources\StudentCallHistoryResourcePC;
use Spatie\Activitylog\Models\Activity;
use Throwable;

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
        $student = auth('student')
            ->user()
            ->load([
                'performanceCoachStartAndPause',
                'performanceCoaches.user'
            ]);
        $request->request->add([
            'studentPerformanceCoachStartAndPause' =>
                $student->performanceCoachStartAndPause
        ]);
        $studentID = $student->id;

        $data = PerformanceCoachCallSchedule::query()
            ->filterAndSearchForStudentCallHistory($request->all(), $studentID)
            ->with([
                'student',
                'performanceCoach',
                'callOutcome',
                'category',
                'suspended_category',
                'slots'
            ])
            ->withCount([
                'studentCsatForm as csat_count',
                'slots as total_slot'
            ])
            ->orderBy('overdue_on')
            ->orderBy(
                Student::select('full_name')->whereColumn(
                    'students.id',
                    'performance_coach_call_schedules.student_id'
                )
            )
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
                'currentPc' => $student->performanceCoaches
                    ->where('status', '=', PerformanceCoachStudents::ACTIVE)
                    ->first()?->user?->full_name,
                'currentPcId' => $student->performanceCoaches
                    ->where('status', '=', PerformanceCoachStudents::ACTIVE)
                    ->first()?->user?->id,
                'currentPcEmail' => $student->performanceCoaches
                    ->where('status', '=', PerformanceCoachStudents::ACTIVE)
                    ->first()?->user?->email,
                'currentPcPhone' => $student->performanceCoaches
                    ->where('status', '=', PerformanceCoachStudents::ACTIVE)
                    ->first()?->user?->phone,
                'currentPcImageUrl' => null,
                'current' => 1,
                'perPage' => $rows,
                'range' => rangeForPagination($data),
                'reportAnIssueMessage' =>
                    $student->performanceCoachReport?->comment,
                'currentStatusWithPc' => $this->checkStudentPcStatus($student)
            ]
        ]);
    }

    public function schedule_log($callId)
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $paginator = Activity::query()
            ->where('subject_type', '=', PerformanceCoachCallSchedule::class)
            ->where('subject_id', '=', $callId)
            ->with(['causer'])
            ->orderBy('id', 'DESC')
            ->get();
        return [
            'status' => 'success',
            'fixed_slots' => CallLogResource::collection($paginator)
        ];
    }

    public function scheduleSlotsDates()
    {
        $studentId = \request()->has('studentId')
            ? \request('studentId')
            : auth('student')->user()->id;

        $calls = PerformanceCoachCallSchedule::query()
            ->select(['overdue_on', 'id'])
            ->where(function (Builder $builder) use ($studentId) {
                $builder
                    ->where('student_id', $studentId)
                    ->whereHas('slots')
                    ->when(!is_null(\request('pcId')), function (
                        Builder $query
                    ) {
                        $query->where('performance_coach_id', \request('pcId'));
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
            ->orWhere(function (Builder $builder) use ($studentId) {
                $builder
                    ->where('student_id', $studentId)
                    ->whereNotNull('range_id')
                    ->when(!is_null(\request('pcId')), function (
                        Builder $query
                    ) {
                        $query->where('performance_coach_id', \request('pcId'));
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

        return response()->json([
            'status' => 'success',
            'data' => $calls
                ->unique('overdue_on')
                ->pluck('overdue_on')
                ->toArray()
        ]);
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

    /**
     * @throws Throwable
     */
    public function bookSlot(Request $request): JsonResponse
    {
        $student = auth('student')->user();

        $request->validate([
            'callDate' => ['required', 'date', 'date_format:Y-m-d'],
            'comment' => ['required', 'string'],
            'slotId' => ['array', 'required_without:rangeId'],
            'slotId.*' => [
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

        if ($request->has('rangeId')) {
            $call = PerformanceCoachCallSchedule::query()->create([
                'student_id' => $student->id,
                'performance_coach_id' => $performanceCoachId,
                'type' => PerformanceCoachCallSchedule::TYPE_STUDENT_BOOKED,
                'is_old_pc' =>
                    PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH,
                'due_on' => $request->callDate,
                'overdue_on' => $request->callDate,
                'booked_call' => $request->callDate,
                'range_id' => $request->rangeId ?? null
            ]);

            activity('performance coach re-scheduled history')
                ->causedBy(auth('student')->user())
                ->on($call)
                ->event('call re-scheduled')
                ->withProperty(
                    'bookSlotOn',
                    $request->callDate .
                        ' ' .
                        getBookingTime($call->slots, $call->range)
                )
                ->withProperty('type', 'new')
                ->log($request->comment);

            $performanceCoach = $call->performanceCoach;
            Mail::to($performanceCoach->email)->queue(
                new PerformanceCoachStudentBookOneOnOneEmail(
                    $performanceCoach,
                    $student,
                    Carbon::make($request->callDate)->format('Y-m-d') .
                        ' ' .
                        getBookingTime($call->slots, $call->range)
                )
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Successfully range booked'
            ]);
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

        $bookedCall = DB::transaction(function () use (
            $slots,
            $request,
            $performanceCoachId,
            $student
        ) {
            $call = PerformanceCoachCallSchedule::query()->create([
                'student_id' => $student->id,
                'performance_coach_id' => $performanceCoachId,
                'type' => PerformanceCoachCallSchedule::TYPE_STUDENT_BOOKED,
                'is_old_pc' =>
                    PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH,
                'due_on' => $request->callDate,
                'overdue_on' => $request->callDate,
                'booked_call' => $request->callDate
            ]);

            activity('performance coach re-scheduled history')
                ->causedBy(auth('student')->user())
                ->on($call)
                ->event('call re-scheduled')
                ->withProperty(
                    'bookSlotOn',
                    $request->callDate .
                        ' ' .
                        getBookingTime($call->slots, $call->range)
                )
                ->withProperty('type', 'new')
                ->log($request->comment);

            $collection = collect($slots)
                ->map(function ($item) use ($call) {
                    return [
                        'call_id' => $call->id,
                        'slot_id' => $item,
                        'created_at' => now(),
                        'updated_at' => now()
                    ];
                })
                ->toArray();
            PerformanceCoachCallScheduleSlots::query()->insert($collection);

            $performanceCoach = $call->performanceCoach;
            $call = $call->fresh();

            Mail::to($performanceCoach->email)->queue(
                new PerformanceCoachStudentBookOneOnOneEmail(
                    $performanceCoach,
                    $student,
                    Carbon::make($request->callDate)->format('Y-m-d') .
                        ' ' .
                        getBookingTime($call->slots, $call->range)
                )
            );

            return $call;
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully slot booked',
            'googleCalender' => $this->generateGoogleCalenderLink(
                $bookedCall,
                $request->get('comment')
            )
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
            ],
            'rangeId' => [
                'required_without:slotId',
                'exists:performance_coach_ranges,id',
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

        if ($request->has('rangeId')) {
            PerformanceCoachCallScheduleSlots::query()
                ->where('call_id', $performanceCoachCallSchedule->id)
                ->delete();

            if (!is_null($performanceCoachCallSchedule->booked_call)) {
                $performanceCoachCallSchedule->update([
                    'overdue_on' => $request->callDate,
                    'range_id' => $request->rangeId,
                    'slot_updated_by' => PerformanceCoachCallSchedule::STUDENT
                ]);
            } else {
                $bookedCall = $performanceCoachCallSchedule->overdue_on;
                $performanceCoachCallSchedule->update([
                    'overdue_on' => $request->callDate,
                    'booked_call' => $bookedCall,
                    'range_id' => $request->rangeId,
                    'slot_updated_by' => PerformanceCoachCallSchedule::STUDENT
                ]);
            }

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
                        'Preferred date time selected by Student.'
                );

            $performanceCoachCallSchedule = $performanceCoachCallSchedule->fresh();

            $performanceCoach = $performanceCoachCallSchedule->performanceCoach;
            Mail::to($performanceCoach->email)->queue(
                new PerformanceCoachStudentCallUpdatedEmail(
                    $performanceCoach,
                    $performanceCoachCallSchedule->student,
                    Carbon::make($request->callDate)->format('Y-m-d') .
                        ' ' .
                        'After ' .
                        $performanceCoachCallSchedule->range->range_time .
                        ' hrs'
                )
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Slot updated successfully'
            ]);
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
            PerformanceCoachCallScheduleSlots::query()
                ->where('call_id', $performanceCoachCallSchedule->id)
                ->delete();
            if (!is_null($performanceCoachCallSchedule->booked_call)) {
                $performanceCoachCallSchedule->update([
                    'overdue_on' => $request->callDate,
                    'slot_updated_by' => PerformanceCoachCallSchedule::STUDENT
                ]);
            } else {
                $bookedCall = $performanceCoachCallSchedule->overdue_on;
                $performanceCoachCallSchedule->update([
                    'overdue_on' => $request->callDate,
                    'booked_call' => $bookedCall,
                    'slot_updated_by' => PerformanceCoachCallSchedule::STUDENT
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
            Mail::to($performanceCoach->email)->queue(
                new PerformanceCoachStudentCallUpdatedEmail(
                    $performanceCoach,
                    $performanceCoachCallSchedule->student,
                    Carbon::make($request->callDate)->format('Y-m-d') .
                        ' ' .
                        Carbon::make(
                            $performanceCoachCallSchedule->slots->first()
                                ?->start_time
                        )->format('H:i') .
                        ' hrs - ' .
                        Carbon::make(
                            $performanceCoachCallSchedule->slots->last()
                                ?->end_time
                        )->format('H:i') .
                        ' hrs'
                )
            );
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
                $request->comment ?? 'Preferred date time selected by Student.'
            );

        return response()->json([
            'status' => 'success',
            'message' => 'Slot updated successfully',
            'googleCalender' => $this->generateGoogleCalenderLink(
                $performanceCoachCallSchedule->fresh(),
                $request->get('comment')
            )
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

        return $this->returnSlots(
            $currentTime,
            $performanceCoachId,
            $validatedData['date']
        );
    }

    /**
     * @throws Throwable
     */
    public function studentWeekdayAvailability(Request $request)
    {
        $request->validate([
            'data' => 'nullable|array',
            'data.*.rangeId' =>
                'required_with:data|integer|exists:performance_coach_ranges,id',
            'data.*.weekDayId' =>
                'required_with:data|integer|exists:week_days,id'
        ]);

        $student = auth('student')->user();

        // store the data in the database
        DB::transaction(function () use ($request, $student) {
            $student->weekdayAvailability()->delete();

            if ($request->has('data')) {
                StudentWeekDayAvailability::query()->insert(
                    collect($request['data'])
                        ->map(function ($item) use ($student) {
                            return [
                                'student_id' => $student->id,
                                'weekday_id' => $item['weekDayId'],
                                'range_id' => $item['rangeId']
                            ];
                        })
                        ->toArray()
                );
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully availability marked'
        ]);
    }

    public function performanceCoachingUpdateStatus(): JsonResponse
    {
        $student = auth('student')->user();
        $performanceCoachStartAndPause =
            $student->performanceCoachStartAndPause;

        if (
            $performanceCoachStartAndPause->isNotEmpty() &&
            $performanceCoachStartAndPause->last()->status ==
                PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE
        ) {
            $performanceCoachStartAndPause->last()->update([
                'status' =>
                    PerformanceCoachStartAndPause::REQUEST_PAUSE_CANCELED_BY_STUDENT,
                'cancel_pause_request_on' => now()
            ]);

            activity('performance-coaching-status')
                ->causedBy($student)
                ->event('cancel_pause_request')
                ->performedOn($student)
                ->withProperties([
                    'cancel_pause_request_on' => now()
                ])
                ->log(
                    $student->full_name .
                        ' (' .
                        $student->email .
                        ') ' .
                        'canceled the performance coaching pause request.'
                );

            return response()->json([
                'status' => 'success',
                'message' =>
                    'Performance coaching pause request cancelled successfully'
            ]);
        }

        if (
            $performanceCoachStartAndPause->isNotEmpty() &&
            $performanceCoachStartAndPause->last()->status ==
                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN
        ) {
            $performanceCoachStartAndPause->last()->update([
                'status' => PerformanceCoachStartAndPause::REQUEST_FOR_RESUME,
                'resume_request_on' => now()
            ]);

            activity('performance-coaching-status')
                ->causedBy($student)
                ->event('resume_request')
                ->performedOn($student)
                ->withProperties([
                    'resume_request_on' => now()
                ])
                ->log(
                    $student->full_name .
                        ' (' .
                        $student->email .
                        ') ' .
                        'requested to resume the performance coaching.'
                );

            Mail::to([
                'saumya@lawsikho.in',
                'abhyuday@ipleaders.in',
                'ramanuj@ipleaders.in'
            ])->queue(
                new PerformanceCoachStudentRequestForResumeEmail($student)
            );

            return response()->json([
                'status' => 'success',
                'message' =>
                    'Performance coaching resume request sent successfully'
            ]);
        }

        if (
            $performanceCoachStartAndPause->isNotEmpty() &&
            $performanceCoachStartAndPause->last()->status ==
                PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
        ) {
            $performanceCoachStartAndPause->last()->update([
                'status' =>
                    PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
                'cancel_resume_request_on' => now()
            ]);

            activity('performance-coaching-status')
                ->causedBy($student)
                ->event('cancel_resume_request')
                ->performedOn($student)
                ->withProperties([
                    'cancel_resume_request_on' => now()
                ])
                ->log(
                    $student->full_name .
                        ' (' .
                        $student->email .
                        ') ' .
                        'canceled the performance coaching resume request.'
                );

            return response()->json([
                'status' => 'success',
                'message' =>
                    'Performance coaching resume request cancelled successfully'
            ]);
        }

        // create the performance coach start and pause record
        $student->performanceCoachStartAndPause()->create([
            'status' => PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE,
            'pause_request_on' => now()
        ]);

        activity('performance-coaching-status')
            ->causedBy($student)
            ->event('pause_request')
            ->performedOn($student)
            ->withProperties([
                'pause_request_on' => now()
            ])
            ->log(
                $student->full_name .
                    ' (' .
                    $student->email .
                    ') ' .
                    'requested to pause the performance coaching.'
            );

        Mail::to([
            'saumya@lawsikho.in',
            'abhyuday@ipleaders.in',
            'ramanuj@ipleaders.in'
        ])->queue(new PerformanceCoachStudentRequestForPauseEmail($student));

        return response()->json([
            'status' => 'success',
            'message' => 'Performance coaching pause request sent successfully'
        ]);
    }

    /**
     * @param string $currentTime
     * @param mixed $performanceCoachId
     * @param string $date
     * @return JsonResponse
     */
    private function returnSlots(
        string $currentTime,
        mixed $performanceCoachId,
        string $date
    ): JsonResponse {
        if (Carbon::make($date)->equalTo(today()->format('Y-m-d'))) {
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
            ->select(['id'])
            ->with(['slots'])
            ->get()
            ->pluck(['slots'])
            ->map(function ($item) {
                return $item->pluck('id')->toArray();
            })
            ->flatten()
            ->unique();

        return response()->json([
            'status' => 'success',
            'fixed-slots' => $slots->map(function ($item) use (
                $calls,
                $performanceCoachBlockedSlot
            ) {
                return [
                    'slotId' => $item['id'],
                    'start-time' =>
                        Carbon::make($item['start_time'])->format('H:i') .
                        ' hrs',
                    'end_time' =>
                        Carbon::make($item['end_time'])->format('H:i') . ' hrs',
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
                    'slot' =>
                        Carbon::make($item['range_time'])->format('H') . ' hrs'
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

    /**
     * @param string $date
     * @return JsonResponse
     */
    public function slotsIndex2(Request $request, string $date): JsonResponse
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
                'availability' => $this->checkSlotAvailability(
                    $item,
                    $performanceCoachBlockedSlot,
                    $slotsFormCalls
                ),
                'studentDetails' => $studentDetails
            ];
        });

        $openSlots = $slots->filter(function ($item) use ($bookedSlots) {
            return !$bookedSlots->contains($item);
        });

        $openSlots = $openSlots->map(function ($item) use (
            $performanceCoachBlockedSlot,
            $slotsFormCalls
        ) {
            return [
                'slotId' => $item['id'],
                'start-time' =>
                    Carbon::make($item['start_time'])->format('H:i') . ' hrs',
                'end_time' =>
                    Carbon::make($item['end_time'])->format('H:i') . ' hrs',
                'availability' => $this->checkSlotAvailability(
                    $item,
                    $performanceCoachBlockedSlot,
                    $slotsFormCalls
                ),
                'studentDetails' => null
            ];
        });

        // check if $bookedSlotsWithStudentDetails is empty
        if ($bookedSlotsWithStudentDetails->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'fixed-slots' => $openSlots->sortBy('slotId')->values(),
                'studentAvailability' => $this->checkStudentWeekDayAvailability(
                    $validatedData['student_id'],
                    $date
                )
            ]);
        }

        $allSlots = $bookedSlotsWithStudentDetails->merge($openSlots);

        return response()->json([
            'status' => 'success',
            'fixed-slots' => $allSlots->sortBy('slotId')->values(),
            'studentAvailability' => $this->checkStudentWeekDayAvailability(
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
    public function getSlotsAndRanges($startDate = null, $endDate = null): mixed
    {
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
                    'availability' => $this->checkSlotAvailability(
                        $item,
                        $performanceCoachBlockedSlot,
                        $slotsFormCalls
                    ),
                    'studentDetails' => $studentDetails
                ];
            });

            $openSlots = $slots->filter(function ($item) use ($bookedSlots) {
                return !$bookedSlots->contains($item);
            });

            $openSlots = $openSlots->map(function ($item) use (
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
                    'availability' => $this->checkSlotAvailability(
                        $item,
                        $performanceCoachBlockedSlot,
                        $slotsFormCalls
                    ),
                    'studentDetails' => null
                ];
            });

            // check if $bookedSlotsWithStudentDetails is empty
            if ($bookedSlotsWithStudentDetails->isEmpty()) {
                return response()->json([
                    'status' => 'success',
                    'fixed-slots' => $openSlots->sortBy('slotId')->values()
                ]);
            }

            $allSlots = $bookedSlotsWithStudentDetails->merge($openSlots);

            return response()->json([
                'status' => 'success',
                'fixed-slots' => $allSlots->sortBy('slotId')->values()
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

    public function issuePerformanceCoachNotAllocated(Request $request)
    {
        $validatedData = $request->validate([
            'comment' => ['required', 'string']
        ]);
        $student = auth('student')->user();

        if (!is_null($student->performanceCoachReport)) {
            return response()->json(
                ['status' => 'error', 'message' => 'Issue already reported.'],
                409
            );
        }

        PerformanceCoachStudentReport::query()->create([
            'student_id' => $student->id,
            'comment' => $validatedData['comment']
        ]);

        Mail::to([
            'saumya@lawsikho.in',
            'abhyuday@ipleaders.in',
            'ramanuj@ipleaders.in'
        ])->queue(
            new PerformanceCoachStudentReportEmail(
                $student,
                $validatedData['comment']
            )
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully issue reported'
        ]);
    }

    private function checkStudentWeekDayAvailability(
        int $student_id,
        string $date
    ) {
        // get the day name of the date
        $day = Carbon::parse($date)->dayName;

        // check if there is any record in the student availability table where relation weekday is equal to the day name
        $studentAvailability = StudentWeekDayAvailability::query()
            ->where('student_id', $student_id)
            ->whereRelation('weekDay', 'name', 'LIKE', $day)
            ->with(['range'])
            ->first();

        // if there is no record then return null
        if (is_null($studentAvailability)) {
            return null;
        }

        // if there is a record then return the range time on the H format
        return 'After ' .
            Carbon::make($studentAvailability->range->range_time)->format(
                'g:i A'
            ) .
            ' IST';
    }

    public function generalRangeSlots(): JsonResponse
    {
        $performanceCoachRanges = PerformanceCoachRange::all();
        $student = auth('student')->user();
        $availabilities = $student->weekdayAvailability;

        $modifiedCollection = $performanceCoachRanges->map(function (
            $item
        ) use ($availabilities) {
            return [
                'rangeId' => $item->id,
                'slot' =>
                    'After ' .
                    Carbon::parse($item->range_time)->format('g:i A') .
                    ' IST',
                'matchFor' => $availabilities
                    ->where('range_id', '=', $item->id)
                    ->unique('weekday_id')
                    ->pluck('weekday_id')
            ];
        });

        return response()->json([
            'status' => 'success',
            'range-slots' => $modifiedCollection
        ]);
    }

    protected function generateGoogleCalenderLink(
        PerformanceCoachCallSchedule $bookedCall,
        $comment = null
    ) {
        $bookedCall->load(['slots']);

        // get the start date and time of the first slot with Google calendar format
        $startDateTime = Carbon::parse(
            $bookedCall->overdue_on .
                ' ' .
                $bookedCall->slots->first()->start_time
        )->format('Ymd\THis');

        // get the start date and time of the last slot with Google calendar format
        $endDateTime = Carbon::parse(
            $bookedCall->overdue_on . ' ' . $bookedCall->slots->last()->end_time
        )->format('Ymd\THis');

        // create an url for adding a meeting in the Google calendar
        return 'https://calendar.google.com/calendar/r/eventedit?text=' .
            urlencode('You have a call with your Performance Coach') .
            '&dates=' .
            $startDateTime .
            '/' .
            $endDateTime .
            '&ctz=Asia/Kolkata&details=' .
            urlencode(
                'Your Performance coach will call you on ' .
                date('F j, Y', strtotime($bookedCall->overdue_on)) .
                ' during ' .
                Carbon::parse($bookedCall->slots->last()->start_time)->format(
                    'g:i a'
                ) .
                ' to ' .
                Carbon::parse($bookedCall->slots->last()->end_time)->format(
                    'g:i a'
                ) .
                " IST. Please be available to attend the call. Thank you.

Important guidelines to derive maximum value from your performance coaching call

1. Please remember to add this meeting to your calendar so that you do not miss this meeting.

2. In case you are not able to adhere to the time slot, kindly reschedule the slot at least 24 hours before.

3. In case of any last minute emergency, please personally call the performance coach and leave them a message regarding the rescheduling at least 1 hour before so that the slot can be given to someone else.

4. In case you do not show up at the appointed slot and do not follow the guidelines above, please note that our time and resources, which could be invested in supporting another student, are wasted. We may not be able to provide you another one-on-one slot for that month.

" .
                !is_null($comment)
                    ? '
----------------------------

Your comment: ' . $comment
                    : ''
            ) .
            '&location=' .
            urlencode('Online') .
            '&sf=true&output=xml';
    }

    /**
     * @param Student $student
     * @return string
     */
    protected function checkStudentPcStatus(Student $student): string
    {
        if ($student->performanceCoachStartAndPause->isEmpty()) {
            return 'pause';
        }

        if (
            $student->performanceCoachStartAndPause->last()->status ==
            PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE
        ) {
            return 'pending_pause_request';
        }

        if (
            $student->performanceCoachStartAndPause->last()->status ==
            PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN
        ) {
            return 'resume';
        }
        if (
            $student->performanceCoachStartAndPause->last()->status ==
            PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
        ) {
            return 'pending_resume_request';
        }
        return 'pause';
    }
}

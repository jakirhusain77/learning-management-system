<?php

namespace Modules\PerformanceCoach\Http\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\PerformanceCoach\Emails\PCAllocationMail;
use Modules\PerformanceCoach\Emails\PerformanceCoachStudentAllocationEmail;
use Modules\PerformanceCoach\Emails\PerformanceCoachStudentReAllocationEmail;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallOutcome;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachCategory;
use Modules\PerformanceCoach\Entities\PerformanceCoachSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\PerformanceCoach\Entities\PerformanceCoachSuspendedCategory;
use Modules\PerformanceCoach\Http\Jobs\PerformanceCoachCsvExportJob;
use Modules\PerformanceCoach\Http\Requests\PCAllocationRequest;
use Modules\PerformanceCoach\Http\Resources\AllocationResource;
use Modules\PerformanceCoach\Http\Resources\CallScheduleAllocationResource;
use Modules\PerformanceCoach\Jobs\PCAllocationJob;
use Modules\Student\Entities\Student;
use Throwable;

trait PCMasterTrait
{
    public function pc_allocate(PCAllocationRequest $request)
    {
        $studentId = $request->input('studentId');
        $pcId = $request->input('pcId');
        $count = 0;

        if ($studentId && $pcId) {
            foreach ($studentId as $val) {
                $pcChange = false;

                $count_student_pc_mapping = PerformanceCoachStudents::where(
                    'student_id',
                    $val
                )
                    ->where('status', PerformanceCoachStudents::ACTIVE)
                    ->get();
                if (count($count_student_pc_mapping) > 0) {
                    $oldPcFetch =
                        $count_student_pc_mapping[0]->performance_coach_id;
                    if ($oldPcFetch != $pcId) {
                        $pcChange = true;
                    }
                }
                if (count($studentId) == 1) {
                    if ($pcChange) {
                        // update portion
                        PerformanceCoachStudents::where(
                            'student_id',
                            $val
                        )->update([
                            'status' => PerformanceCoachStudents::DEACTIVE, // DEACTIVATING THE ROW, IT'S NOT IN CURRENT TABLE. HAVE TO ASK
                            'updated_by' => auth()->user()->id,
                            'updated_at' => date('Y-m-d H:i:s', time())
                        ]);
                        // CHECK IF PC ALREADY ASSOCIATE WITH THIS STUDENT
                        if ($this->updatePCCheck($pcId, $val)) {
                            // UPDATE PC
                            $student = Student::query()
                                ->where('id', $val)
                                ->first();
                            $oldPc = $student
                                ->performanceCoaches()
                                ->where(
                                    'status',
                                    PerformanceCoachStudents::DEACTIVE
                                )
                                ->orderBy('id', 'desc')
                                ->first()->user;
                            PerformanceCoachCallSchedule::where(
                                'student_id',
                                $val
                            )
                                ->whereNull('call_initiated_on')
                                ->update([
                                    'performance_coach_id' => $pcId
                                ]);
                            // UPDATE is_old_pc
                            PerformanceCoachCallSchedule::where(
                                'student_id',
                                $val
                            )
                                ->where('performance_coach_id', $pcId)
                                ->whereNotNull('call_initiated_on')
                                ->update([
                                    'is_old_pc' =>
                                        PerformanceCoachCallSchedule::NEW_PERFORMANCE_COACH
                                ]);
                            PerformanceCoachCallSchedule::where(
                                'student_id',
                                $val
                            )
                                ->where('performance_coach_id', '!=', $pcId)
                                ->whereNotNull('call_initiated_on')
                                ->update([
                                    'is_old_pc' =>
                                        PerformanceCoachCallSchedule::OLD_PERFORMANCE_COACH
                                ]);

                            // Mail for re allocation will go here
                            Mail::to($student?->email)->queue(
                                new PerformanceCoachStudentReAllocationEmail(
                                    User::query()->find($pcId),
                                    $oldPc
                                )
                            );
                        } else {
                            $student = Student::query()
                                ->where('id', $val)
                                ->first();
                            $oldPc = $student
                                ->performanceCoaches()
                                ->where(
                                    'status',
                                    PerformanceCoachStudents::DEACTIVE
                                )
                                ->orderBy('id', 'desc')
                                ->first()->user;

                            $pcs = new PerformanceCoachStudents();
                            $pcs->student_id = $val;
                            $pcs->performance_coach_id = $pcId;
                            $pcs->status =
                                count($studentId) == 1
                                    ? PerformanceCoachStudents::ACTIVE
                                    : PerformanceCoachStudents::PENDING;
                            $pcs->created_by = auth()->user()->id;
                            $pcs->save();

                            // UPDATE PC
                            PerformanceCoachCallSchedule::where(
                                'student_id',
                                $val
                            )
                                ->whereNull('call_initiated_on')
                                ->update([
                                    'performance_coach_id' => $pcId
                                ]);
                            // UPDATE is_old_pc
                            PerformanceCoachCallSchedule::where(
                                'student_id',
                                $val
                            )
                                ->whereNotNull('call_initiated_on')
                                ->update([
                                    'is_old_pc' =>
                                        PerformanceCoachCallSchedule::OLD_PERFORMANCE_COACH
                                ]);

                            // Mail for re allocation will go here
                            Mail::to($pcs->student->email)->queue(
                                new PerformanceCoachStudentReAllocationEmail(
                                    $pcs->user,
                                    $oldPc
                                )
                            );
                        }
                    } else {
                        $countPCStudent = PerformanceCoachStudents::where(
                            'student_id',
                            $val
                        )->first();
                        if (!$countPCStudent) {
                            $pcs = new PerformanceCoachStudents();
                            $pcs->student_id = $val;
                            $pcs->performance_coach_id = $pcId;
                            $pcs->status =
                                count($studentId) == 1
                                    ? PerformanceCoachStudents::ACTIVE
                                    : PerformanceCoachStudents::PENDING;
                            $pcs->created_by = auth()->user()->id;
                            $pcs->save();

                            // Mail of allocation will go here
                            Mail::to($pcs->student->email)->queue(
                                new PerformanceCoachStudentAllocationEmail(
                                    $pcs->user
                                )
                            );

                            $this->callSchedular(
                                date('Y-m-d H:i:s'),
                                date('Y-m-d H:i:s', strtotime('+90 days')),
                                $val,
                                $pcId
                            );
                        } else {
                            $count++;
                        }
                    }
                } else {
                    if ($pcChange) {
                        PerformanceCoachStudents::where(
                            'student_id',
                            $val
                        )->update([
                            'status' => PerformanceCoachStudents::DEACTIVE,
                            'updated_by' => auth()->user()->id,
                            'updated_at' => date('Y-m-d H:i:s', time())
                        ]);
                        if (!$this->updatePCCheck($pcId, $val)) {
                            $student = Student::query()
                                ->where('id', $val)
                                ->first();

                            $oldPc = $student
                                ->performanceCoaches()
                                ->where(
                                    'status',
                                    PerformanceCoachStudents::DEACTIVE
                                )
                                ->orderBy('id', 'desc')
                                ->first()->user;

                            $pcs = new PerformanceCoachStudents();
                            $pcs->student_id = $val;
                            $pcs->performance_coach_id = $pcId;
                            $pcs->status =
                                count($studentId) == 1
                                    ? PerformanceCoachStudents::ACTIVE
                                    : PerformanceCoachStudents::PENDING;
                            $pcs->created_by = auth()->user()->id;
                            $pcs->save();

                            // Mail for re allocation will go here
                            Mail::to($pcs->student->email)->queue(
                                new PerformanceCoachStudentReAllocationEmail(
                                    $pcs->user,
                                    $oldPc
                                )
                            );
                        } else {
                            $count++;
                        }
                    } else {
                        $countPCStudent = PerformanceCoachStudents::where(
                            'student_id',
                            $val
                        )->first();
                        if (!$countPCStudent) {
                            $pcs = new PerformanceCoachStudents();
                            $pcs->student_id = $val;
                            $pcs->performance_coach_id = $pcId;
                            $pcs->status =
                                count($studentId) == 1
                                    ? PerformanceCoachStudents::ACTIVE
                                    : PerformanceCoachStudents::PENDING;
                            $pcs->created_by = auth()->user()->id;
                            $pcs->save();

                            // Mail for allocation will go here
                            Mail::to($pcs->student->email)->queue(
                                new PerformanceCoachStudentAllocationEmail(
                                    $pcs->user
                                )
                            );
                        } else {
                            $count++;
                        }
                    }
                }
            }
            PCAllocationJob::dispatch($pcId, $studentId, auth()->user());

            $studentsCount = count($studentId) - $count;
            // PC MAIL
            if ($studentsCount > 0) {
                $user = User::find($pcId);
                $data['subject'] = $this->getPcMailAllocationSubject(
                    $user,
                    $studentsCount
                );
                $data['count'] = $studentsCount;
                Mail::to($user->email)->send(new PCAllocationMail(data: $data));
            }
            return [
                'status' => 'success',
                'message' =>
                    'PC Allocation successful, Please Check Notification For Status'
            ];
        }
    }

    private function updatePCCheck($pc_id, $student_id): bool
    {
        $pc_student = PerformanceCoachStudents::where('student_id', $student_id)
            ->where('performance_coach_id', $pc_id)
            ->where('status', PerformanceCoachStudents::DEACTIVE)
            ->first();
        if ($pc_student) {
            $pc_student->update([
                'status' => PerformanceCoachStudents::ACTIVE,
                'last_recently_added_visit' => null
            ]);
            return true;
        }
        return false;
    }

    public function callSchedular($startDate, $endDate, $stuId, $pcId)
    {
        // $endDateCh
        $diff =
            strtotime($endDate) - strtotime($startDate) > 0
                ? (strtotime($endDate) - strtotime($startDate)) / 86400
                : null;

        if ($diff) {
            $this->countDate(
                1,
                $startDate,
                $endDate,
                $stuId,
                $pcId
                // $endDateCh
            );
        }
    }

    public function countDate($number, $stdate, $endDate, $stuId, $pcId)
    {
        // $endDateCh
        // $weeklyLimit = $this->config->item('weeklyLimit');
        $weeklyLimit = 12;
        if ($number <= $weeklyLimit) {
            if ($number == 1) {
                $stdate = date('Y-m-d', $this->findLastMonday($stdate));
            }
            $dueDate = date('Y-m-d', strtotime('+6 day', strtotime($stdate)));
            if ($dueDate < $endDate) {
                $pccs = new PerformanceCoachCallSchedule();
                $pccs->student_id = $stuId;
                $pccs->performance_coach_id = $pcId;
                $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
                $pccs->due_on = $stdate;
                $pccs->overdue_on = $dueDate;
                $pccs->save();

                $stdate = $dueDate;
                $this->countDate(
                    $number + 1,
                    date('Y-m-d', strtotime('+1 day', strtotime($stdate))),
                    $endDate,
                    $stuId,
                    $pcId
                    // $endDateCh
                );
            } else {
                return true;
            }
        }
    }

    public function findLastMonday($stdate)
    {
        if (!is_numeric($stdate)) {
            $date = strtotime($stdate);
        }
        if (date('w', $date) == 1) {
            return $date;
        } else {
            return strtotime('last monday', $date);
        }
    }

    /**
     * @param int $id
     * @return AnonymousResourceCollection
     */
    public function pc_dashboard_allocation(): mixed
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $data = $this->performanceCoachCallRepository->allWithSearchForDetailss(
            relations: [
                'student',
                'student.enrollments.batchAssigner',
                'student.enrollments.course',
                'student.enrollments.batch',
                'student.enrollments.package',
                'student.performanceCoachStartAndPause'
            ],
            count: $rows
        );
        // RECENTLY ADDED COUNT
        $recentlyAdded = PerformanceCoachStudents::query()
            ->where('performance_coach_id', auth()->user()->id)
            ->where('status', PerformanceCoachStudents::ACTIVE)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
            ->whereNull('last_recently_added_visit')
            ->count();
        // UPDATE 'last_recently_added_visit' COLUMN IF ACTIVE AND HAVE 'recentlyAdded' condition
        if (
            request()?->has('allocationType') &&
            request()?->allocationType == 'recentlyAdded'
        ) {
            PerformanceCoachStudents::where(
                'status',
                PerformanceCoachStudents::ACTIVE
            )
                ->where('performance_coach_id', auth()->user()->id)
                ->update([
                    'last_recently_added_visit' => now()
                ]);
        }
        return AllocationResource::collection($data)->additional([
            'meta' => [
                'allAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailssWithOutPaginationCount(),
                'currentAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailssWithOutPaginationCurrentAllocationCount(),
                'pauseAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailssWithOutPaginationPausedAllocationCount(),
                'recentlyAdded' => $recentlyAdded,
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
                            ->where('performance_coach_id', auth()->user()->id)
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
                            ->where('performance_coach_id', auth()->user()->id)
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
                            ->where('performance_coach_id', auth()->user()->id)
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
                            ->where('performance_coach_id', auth()->user()->id)
                            ->whereNull('call_initiated_on')
                            ->where(
                                'overdue_on',
                                '>=',
                                today()->format('Y-m-d')
                            )
                    )
                    ->count(),
                'range' => $this->calculateRangeForCursorss($rows)
            ]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursorss($rows): array
    {
        $totalRecordsCount = $this->performanceCoachCallRepository->allWithSearchWithOutPaginationCountss();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems) {
                $itemsBeforeCursorCount = $this->performanceCoachCallRepository->allWithSearchCountWithNextPageCursorss(
                    $cursor->id,
                    ['*']
                );
                $rangeStart = 1;
                $from = $itemsBeforeCursorCount + $rangeStart;
                $to = min($totalRecordsCount, $rows + $itemsBeforeCursorCount);
                return [
                    'from' => $from,
                    'to' => $to,
                    'total' => $totalRecordsCount
                ];
            }
            

            $totalAfterCursor = $this->performanceCoachCallRepository->allWithSearchCountWithPreviousPageCursorss(
                $cursor->id,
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
     * @param $callType
     * @return AnonymousResourceCollection
     */
    public function pc_dashboard_call_schedule(
        $callType
    ): AnonymousResourceCollection {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $data = $this->performanceCoachCallRepository->allWithSearchForDetailsss(
            // Available values : onSchedule, missed, slipped, upcoming
            callType: $callType,
            relations: [
                'student.enrollments.batchAssigner',
                'student.performanceCoachStartAndPause',
                'student.enrollments.course',
                'student.enrollments.batch',
                'student.enrollments.package',
                'category',
                'performanceCoach',
                'callOutcome',
                'slots'
            ],
            count: $rows
        );
        return CallScheduleAllocationResource::collection($data)->additional([
            'meta' => [
                'allAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailsssWithOutPaginationCount(),
                'currentAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailsssWithOutPaginationCurrentAllocationCount(),
                'recentlyAdded' => $this->performanceCoachCallRepository->allWithSearchForDetailsssWithOutPaginationRecentlyAddedCount(),
                'pauseAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailssWithOutPaginationPausedAllocationCount(),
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
                            ->where(
                                'performance_coach_id',
                                '=',
                                auth()->user()->id
                            )
                            ->onSchedule()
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
                            ->where(
                                'performance_coach_id',
                                '=',
                                auth()->user()->id
                            )
                            ->missedCall()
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
                            ->where(
                                'performance_coach_id',
                                '=',
                                auth()->user()->id
                            )
                            ->slippedCall()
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
                            ->where(
                                'performance_coach_id',
                                '=',
                                auth()->user()->id
                            )
                            ->upcomingCall()
                    )
                    ->upcomingWeekCalls(\request()->all())
                    ->count(),
                'range' => [
                    'from' => $data->firstItem(),
                    'to' => $data->lastItem(),
                    'total' => $data->total()
                ]
            ]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursorsss($rows, $callType): mixed
    {
        $totalRecordsCount = $this->performanceCoachCallRepository->allWithSearchWithOutPaginationCountsss(
            $callType
        );
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->performanceCoachCallRepository->allWithSearchCountWithNextPageCursorsss(
                    $callType,
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->performanceCoachCallRepository->allWithSearchCountWithPreviousPageCursorsss(
                $callType,
                $cursor->id,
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
     * @param $callId
     * @param Request $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function update_call($callId, Request $request): JsonResponse
    {
        $request->validate([
            'callInitAt' => 'required',
            'duration' => 'required',
            'callCategory' => ['required', 'string'],
            'outcome' => 'required',
            'link' => [
                'nullable',
                'url',
                'starts_with:https://drive.google.com/'
            ]
        ]);

        $category = PerformanceCoachCategory::query()
            ->where('name', $request->input('callCategory'))
            ->first();

        // if the category is not found, return error
        if (!$category) {
            return apiResponse('error', 'Call Category Not Found', 404);
        }

        $suspended_category = null;
        if ($request->has('callSuspended')) {
            $callSuspended = PerformanceCoachSuspendedCategory::query()
                ->where('name', $request->input('callSuspended'))
                ->first();
            if (!$callSuspended) {
                return apiResponse(
                    'error',
                    'Suspended Category Not Found',
                    404
                );
            }
            $suspended_category = $callSuspended->id;
        }

        $call = PerformanceCoachCallSchedule::query()
            ->where('id', $callId)
            ->with(['callOutcome'])
            ->first();

        // check if the call outcome is not created
        if ($call?->callOutcome) {
            return apiResponse([], 'Call outcome already added.', 'error', 403);
        }

        DB::transaction(static function () use (
            $request,
            $call,
            $category,
            $suspended_category
        ) {
            $call?->update([
                'call_initiated_on' => $request->input('callInitAt'),
                'category_id' => $category->id,
                'suspended_category_id' => $suspended_category,
                'call_duration' => $request->input('duration'),
                'status' => 1
            ]);

            $outcome = PerformanceCoachCallOutcome::query()->create([
                'pc_call_schedule_id' => $call->id,
                'outcome' => $request->input('outcome'),
                'link' => $request->input('link')
            ]);
        });

        return apiResponse(
            'success',
            'Call Updated Successfully',
            'success',
            201
        );
    }

    /**
     * @param $callId
     * @param Request $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function update_call_link($callId, Request $request): JsonResponse
    {
        $user = auth()->user();
        $request->validate([
            'link' => [
                'nullable',
                'url',
                'starts_with:https://drive.google.com/'
            ]
        ]);

        $call = PerformanceCoachCallSchedule::query()
            ->where('id', $callId)
            ->with(['callOutcome'])
            ->first();

        if ($call?->performance_coach_id !== auth()->user()->id) {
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
            activity()
                ->on($user)
                ->by($user)
                ->withProperties([
                    'name' => $user->full_name,
                    'email' => $user->email,
                    'previous_link' => $call?->callOutcome->link,
                    'new_link' => $request->input('link')
                ])
                ->event('PC Call Link Updated')
                ->log('PC Call Link edited by user himself.');
            $call?->callOutcome->update([
                'link' => $request->input('link')
            ]);
        }

        return apiResponse(
            'success',
            'Call Updated Successfully',
            'success',
            200
        );
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursors($rows): array
    {
        $totalRecordsCount = $this->coachRepository->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->coachRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->coachRepository->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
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
     * @return JsonResponse
     */
    public function export(): JsonResponse
    {
        $request = request();

        PerformanceCoachCsvExportJob::dispatch(
            $request?->user(),
            $request?->all()
        );

        return apiResponse('', 'Performance Coach Csv file exporting started');
    }

    /**
     * @param User $user
     * @param int $studentsCount
     * @return string
     */
    private function getPcMailAllocationSubject(
        User $user,
        int $studentsCount
    ): string {
        $subject =
            "Hello $user->full_name, You've been assigned to " .
            $studentsCount .
            ' new ';

        $studentStr = $studentsCount == 1 ? 'student' : 'students';
        return $subject . $studentStr;
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function bookedSlotsDates(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'email' => ['required', 'email']
        ]);

        $performanceCoachId = User::query()
            ->where('email', $validatedData['email'])
            ->first()?->id;

        if (!$performanceCoachId) {
            return apiResponse(
                [],
                'Performance coach not found with this email.',
                'error',
                404
            );
        }

        $calls = PerformanceCoachCallSchedule::query()
            ->select(['overdue_on', 'id'])
            ->where(function (Builder $builder) use ($performanceCoachId) {
                $builder
                    ->where('performance_coach_id', $performanceCoachId)
                    ->whereHas('slots')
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
            ->orWhere(function (Builder $builder) use ($performanceCoachId) {
                $builder
                    ->where('performance_coach_id', $performanceCoachId)
                    ->whereNotNull('range_id')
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
}

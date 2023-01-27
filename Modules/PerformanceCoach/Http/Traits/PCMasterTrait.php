<?php

namespace Modules\PerformanceCoach\Http\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Mail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoach\Emails\PCAllocationMail;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallOutcome;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\PerformanceCoach\Http\Jobs\PerformanceCoachCsvExportJob;
use Modules\PerformanceCoach\Http\Requests\PCAllocationRequest;
use Modules\PerformanceCoach\Http\Resources\AllocationResource;
use Modules\PerformanceCoach\Http\Resources\CallScheduleAllocationResource;
use Modules\PerformanceCoach\Jobs\PCAllocationJob;
use Modules\Student\Entities\Student;

trait PCMasterTrait
{
    public function pc_allocate(PCAllocationRequest $request)
    {
        $studentId = $request->input('studentId');
        $pcId = $request->input('pcId');
        $count = 0;

        if ($studentId && $pcId) {
            PCAllocationJob::dispatch($pcId, $studentId, auth()->user());
            // PC MAIL
            $user = User::find($pcId);
            $data['subject'] = "Hello $user->full_name, You've been assigned to new students";
            $data['count'] = count($studentId);
            Mail::to($user->email)->send(
                new PCAllocationMail(data: $data)
            );
            return [
                'status' => 'success',
                'message' => 'PC Allocation successful, Please Check Notification For Status'
            ];
        }
    }

    public function callSchedular(
        $startDate,
        $endDate,
        $stuId,
        $pcId,
        // $endDateCh
    ) {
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
                $pcId,
                // $endDateCh
            );
        }
    }

    public function countDate(
        $number,
        $stdate,
        $endDate,
        $stuId,
        $pcId,
        // $endDateCh
    ) {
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
                // if ($endDateCh) {
                //     // t($stdate,1);
                //     $pccs = PerformanceCoachCallSchedule::where(
                //         'student_id',
                //         $stuId
                //     )
                //         ->where('due_on', $stdate)
                //         ->where('status', PerformanceCoachCallSchedule::ACTIVE)
                //         ->count();
                //     if ($pccs == 0) {
                //         $pccs = new PerformanceCoachCallSchedule();
                //         $pccs->student_id = $stuId;
                //         $pccs->performance_coach_id = $pcId;
                //         $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
                //         $pccs->due_on = $stdate;
                //         $pccs->overdue_on = $dueDate;
                //         $pccs->save();
                //     }
                //     $stdate = $dueDate;
                // } else {
                //     $pccs = new PerformanceCoachCallSchedule();
                //     $pccs->student_id = $stuId;
                //     $pccs->performance_coach_id = $pcId;
                //     $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
                //     $pccs->due_on = $stdate;
                //     $pccs->overdue_on = $dueDate;
                //     $pccs->save();

                //     $stdate = $dueDate;
                // }
                $this->countDate(
                    $number + 1,
                    date('Y-m-d', strtotime('+1 day', strtotime($stdate))),
                    $endDate,
                    $stuId,
                    $pcId,
                    // $endDateCh
                );
            } else {
                // $pccs = new PerformanceCoachCallSchedule();
                // $pccs->student_id = $stuId;
                // $pccs->performance_coach_id = $pcId;
                // $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
                // $pccs->due_on = $stdate;
                // $pccs->overdue_on = $dueDate;
                // $pccs->save();

                return true;
            }
        }
        // } elseif ($number > $weeklyLimit) {
        //     $dueDate = date('Y-m-d', strtotime('+29 day', strtotime($stdate)));
        //     if ($dueDate < $endDate) {
        //         if ($endDateCh) {
        //             // t($stdate,1);
        //             $pccs = PerformanceCoachCallSchedule::where(
        //                 'student_id',
        //                 $stuId
        //             )
        //                 ->where('due_on', $stdate)
        //                 ->where('status', PerformanceCoachCallSchedule::ACTIVE)
        //                 ->count();
        //             if ($pccs == 0) {
        //                 $pccs = new PerformanceCoachCallSchedule();
        //                 $pccs->student_id = $stuId;
        //                 $pccs->performance_coach_id = $pcId;
        //                 $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
        //                 $pccs->due_on = $stdate;
        //                 $pccs->overdue_on = $dueDate;
        //                 $pccs->save();
        //             }
        //             $stdate = $dueDate;
        //         } else {
        //             $pccs = new PerformanceCoachCallSchedule();
        //             $pccs->student_id = $stuId;
        //             $pccs->performance_coach_id = $pcId;
        //             $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
        //             $pccs->due_on = $stdate;
        //             $pccs->overdue_on = $dueDate;
        //             $pccs->save();

        //             $stdate = $dueDate;
        //         }
        //         $this->countDate(
        //             $number + 1,
        //             date('Y-m-d', strtotime('+1 day', strtotime($stdate))),
        //             $endDate,
        //             $stuId,
        //             $pcId,
        //             $endDateCh
        //         );
        //     } else {
        //         $pccs = new PerformanceCoachCallSchedule();
        //         $pccs->student_id = $stuId;
        //         $pccs->performance_coach_id = $pcId;
        //         $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
        //         $pccs->due_on = $stdate;
        //         $pccs->overdue_on = $dueDate;
        //         $pccs->save();

        //         return true;
        //     }
        // }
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
    public function pc_dashboard_allocation(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return AllocationResource::collection(
            $this->performanceCoachCallRepository->allWithSearchForDetailss(
                ['*'],
                relations: [
                    'student',
                    'student.enrollments.batchAssigner',
                    'student.enrollments.course',
                    'student.enrollments.batch',
                    'student.enrollments.package',
                ],
                count: $rows
            )
        )->additional([
            'meta' => [
                'allAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailssWithOutPaginationCount(),
                'currentAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailssWithOutPaginationCurrentAllocationCount(),
                'recentlyAdded' => $this->performanceCoachCallRepository->allWithSearchForDetailssWithOutPaginationRecentlyAddedCount(),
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
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->performanceCoachCallRepository->allWithSearchCountWithNextPageCursorss(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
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

    public function pc_dashboard_call_schedule($callType)
    {
        // Available values : onSchedule, missed, slipped, upcoming
        $type = $callType;
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return CallScheduleAllocationResource::collection(
            $this->performanceCoachCallRepository->allWithSearchForDetailsss(
                callType: $callType,
                columns: ['*'],
                relations: [
                    'student.enrollments.batchAssigner',
                    'student.enrollments.course',
                    'student.enrollments.batch',
                    'student.enrollments.package',
                ],
                count: $rows
            )
        )->additional([
            'meta' => [
                'allAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailsssWithOutPaginationCount($callType=null),
                'currentAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailsssWithOutPaginationCurrentAllocationCount($callType=null),
                'recentlyAdded' => $this->performanceCoachCallRepository->allWithSearchForDetailsssWithOutPaginationRecentlyAddedCount($callType=null),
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
                            ->where(
                                'performance_coach_id',
                                '=',
                                auth()->user()->id
                            )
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
                            ->where(
                                'performance_coach_id',
                                '=',
                                auth()->user()->id
                            )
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
                            ->where(
                                'performance_coach_id',
                                '=',
                                auth()->user()->id
                            )
                            ->whereNull('call_initiated_on')
                            ->where(
                                'overdue_on',
                                '>=',
                                today()->format('Y-m-d')
                            )
                    )
                    ->count(),
                // 'total' => $this->enrollmentRepo->allWithTotalSearch(),
                // 'active' => $this->enrollmentRepo->allWithActiveSearch(),
                // 'deactive' => $this->enrollmentRepo->allWithDeactiveSearch(),
                'range' => $this->calculateRangeForCursorsss($rows, $type)
            ]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursorsss($rows, $callType): mixed
    {
        $totalRecordsCount = $this->performanceCoachCallRepository->allWithSearchWithOutPaginationCountsss($callType);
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

    public function update_call(
        $performance_coach_call_schedule,
        Request $request
    ) {
        $request->validate([
            'callInitAt' => 'required',
            'duration' => 'required',
            'outcome' => 'required'
        ]);
        $pccs = PerformanceCoachCallSchedule::where(
            'id',
            $performance_coach_call_schedule
        )->update([
            'call_initiated_on' => $request->input('callInitAt'),
            'call_duration' => $request->input('duration'),
            'status' => 1
        ]);

        $pcco = new PerformanceCoachCallOutcome();
        $pcco->pc_call_schedule_id = $performance_coach_call_schedule;
        $pcco->outcome = $request->input('outcome');
        $pcco->save();

        if ($pcco) {
            return [
                'status' => 'success',
                'message' => 'Call Update Successful'
            ];
        }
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
}

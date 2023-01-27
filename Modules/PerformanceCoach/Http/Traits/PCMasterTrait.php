<?php

namespace Modules\PerformanceCoach\Http\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoach\Emails\PCAllocationMail;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallOutcome;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachCategory;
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
            $data[
                'subject'
            ] = "Hello $user->full_name, You've been assigned to new students";
            $data['count'] = count($studentId);
            Mail::to($user->email)->send(new PCAllocationMail(data: $data));
            return [
                'status' => 'success',
                'message' => 'PC Allocation successful, Please Check Notification For Status'
            ];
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
                    'student.enrollments.package'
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

    /**
     * @param $callType
     * @return AnonymousResourceCollection
     */
    public function pc_dashboard_call_schedule(
        $callType
    ): AnonymousResourceCollection {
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
                    'category',
                    'callOutcome'
                ],
                count: $rows
            )
        )->additional([
            'meta' => [
                'allAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailsssWithOutPaginationCount(
                    $callType = null
                ),
                'currentAllocation' => $this->performanceCoachCallRepository->allWithSearchForDetailsssWithOutPaginationCurrentAllocationCount(
                    $callType = null
                ),
                'recentlyAdded' => $this->performanceCoachCallRepository->allWithSearchForDetailsssWithOutPaginationRecentlyAddedCount(
                    $callType = null
                ),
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
     * @throws \Throwable
     */
    public function update_call($callId, Request $request): JsonResponse
    {
        $request->validate([
            'callInitAt' => 'required',
            'duration' => 'required',
            'callCategory' => ['required', 'string'],
            'outcome' => 'required'
        ]);

        $category = PerformanceCoachCategory::query()
            ->where('name', $request->input('callCategory'))
            ->first();

        // if the category is not found, return error
        if (!$category) {
            return apiResponse('error', 'Call Category Not Found', 404);
        }

        $call = PerformanceCoachCallSchedule::query()
            ->where('id', $callId)
            ->with(['callOutcome'])
            ->first();

        // check if the call outcome is not created
        if ($call?->callOutcome) {
            return apiResponse([], 'Call outcome already added.', 'error', 403);
        }

        DB::transaction(static function () use ($request, $call, $category) {
            $call?->update([
                'call_initiated_on' => $request->input('callInitAt'),
                'category_id' => $category->id,
                'call_duration' => $request->input('duration'),
                'status' => 1
            ]);

            $outcome = PerformanceCoachCallOutcome::query()->create([
                'pc_call_schedule_id' => $call->id,
                'outcome' => $request->input('outcome')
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

<?php

namespace Modules\PerformanceCoach\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\PerformanceCoach\Http\Jobs\PerformanceCoachAllocationsCsvExportJob;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachAllocationResource;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachDetailsAllocationResource;
use Modules\PerformanceCoach\Http\Traits\PCMasterTrait;
use Modules\PerformanceCoach\Repositories\Interfaces\StudentForPerformanceCoachRepositoryInterface;
use Modules\Student\Entities\Student;

class PerformanceCoachStudentsController extends Controller
{
    use PCMasterTrait;

    public function __construct(
        protected StudentForPerformanceCoachRepositoryInterface $performanceCoachRepository
    ) {
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        $data = $this->performanceCoachRepository->allWithSearch(
            relations: [
                'performanceCoaches.user' => function ($query) {
                    $query->select('id', 'full_name', 'email', 'status');
                },
                'enrollments',
                'performanceCoachStartAndPause',
                'enrollments.course',
                'enrollments.batch',
                'enrollments.package',
                'performanceCoachReport'
            ],
            count: $rows
        );
        return PerformanceCoachAllocationResource::collection(
            $data
        )->additional([
            'meta' => [
                'allocatedPc' => $this->performanceCoachRepository->allWithSearchTotalPcAssigned(),
                'range' => [
                    'from' => $data->firstItem(),
                    'to' => $data->lastItem(),
                    'total' => $data->total()
                ],

                'pausedStudentsCount' => $this->performanceCoachRepository->allWithSearchStudentPauseCount(),
                'requestedPauseStudent' => $this->performanceCoachRepository->allWithSearchRequestStudentPauseCount(),
                'requestedResumeStudent' => $this->performanceCoachRepository->allWithSearchStudentResumeCount()
            ]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->performanceCoachRepository->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->performanceCoachRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->performanceCoachRepository->allWithSearchCountWithPreviousPageCursor(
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
     * @param User $user
     * @return AnonymousResourceCollection
     */
    public function show(User $user): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return PerformanceCoachDetailsAllocationResource::customCollection(
            $this->performanceCoachRepository->allWithSearchForDetails(
                $user->id,
                relations: [
                    'performanceCoachStartAndPause',
                    'enrollments.batchAssigner',
                    'enrollments.course',
                    'enrollments.batch',
                    'enrollments.package',
                    'performanceCoaches'
                ],
                count: $rows
            ),
            $user->id
        )->additional([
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
                    ->count(),
                'range' => $this->calculateRangeForCursorForDetail(
                    $user->id,
                    $rows
                )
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
        $totalRecordsCount = $this->performanceCoachRepository->allWithSearchForDetailsWithOutPaginationCountForPagination(
            $performanceCoachId
        );
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->performanceCoachRepository->allWithSearchForDetailsCountWithNextPageCursor(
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

            $totalAfterCursor = $this->performanceCoachRepository->allWithSearchForDetailsCountWithPreviousPageCursor(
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

    public function export(): JsonResponse
    {
        $request = request();

        PerformanceCoachAllocationsCsvExportJob::dispatch(
            $request?->user(),
            $request?->all(),
            request('pcId') ?? $request?->user()->id
        )->onQueue('default_medium');

        return apiResponse(
            '',
            'CSV export has started, you will receive the link in your mail'
        );
    }

    /**
     * @throws \Throwable
     */
    public function performanceCoachingUpdateStatus(
        Request $request,
        Student $student
    ) {
        $request->validate([
            'pcId' => 'nullable|integer|exists:users,id'
        ]);

        if (!$request->has('pcId')) {
            // get the student latest performanceCoachStartAndPause request from relationship
            $performanceCoachStartAndPause = $student
                ->performanceCoachStartAndPause()
                ->where(
                    'status',
                    '=',
                    PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE
                )
                ->latest()
                ->first();

            // if the student has no performanceCoachStartAndPause request
            if (is_null($performanceCoachStartAndPause)) {
                return apiResponse(
                    '',
                    'Student did not requested for pausing performance coaching.'
                );
            }

            DB::transaction(function () use (
                $performanceCoachStartAndPause,
                $student
            ) {
                // update the performanceCoachStartAndPause to paused
                $performanceCoachStartAndPause->update([
                    'status' =>
                        PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
                    'pause_approved_on' => now(),
                    'pause_approved_by' => auth()->id()
                ]);

                // update the performance coach schedule missed calls is_update_able to not updatable
                PerformanceCoachCallSchedule::query()
                    ->where('student_id', $student->id)
                    ->missedCall()
                    ->update([
                        'is_update_able' =>
                            PerformanceCoachCallSchedule::IS_NOT_UPDATE_ABLE
                    ]);

                // delete the performance coach schedule upcoming calls
                PerformanceCoachCallSchedule::query()
                    ->where('student_id', $student->id)
                    ->upcomingCall()
                    ->delete();
            });

            // return the response
            return apiResponse('', 'Student paused successfully');
        }
    }
}

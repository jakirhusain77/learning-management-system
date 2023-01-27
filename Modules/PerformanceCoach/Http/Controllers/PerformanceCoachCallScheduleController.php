<?php

namespace Modules\PerformanceCoach\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachCallResource;
use Modules\PerformanceCoach\Repositories\Interfaces\PerformanceCoachCallRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Interfaces\StudentForPerformanceCoachRepositoryInterface;
use Modules\Student\Entities\Student;

class PerformanceCoachCallScheduleController extends Controller
{
    public function __construct(
        protected PerformanceCoachCallRepositoryInterface $performanceCoachCallRepository,
        protected StudentForPerformanceCoachRepositoryInterface $performanceCoachRepository
    ) {
    }

    /**
     * @param int $performanceCoachId
     * @return AnonymousResourceCollection
     */
    public function show(int $performanceCoachId): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return PerformanceCoachCallResource::collection(
            $this->performanceCoachCallRepository->allWithSearchForDetails(
                $performanceCoachId,
                relations: [
                    'student.enrollments',
                    'student.enrollments.batchAssigner',
                    'student.enrollments.course',
                    'student.enrollments.batch',
                    'student.enrollments.package',
                    'student.performanceCoach.user',
                    'callOutcome',
                    'category'
                ],
                count: $rows
            )
        )->additional([
            'meta' => [
                'allAllocation' => $this->performanceCoachRepository->allWithSearchForDetailsWithOutPaginationCount(
                    $performanceCoachId
                ),
                'currentAllocation' => $this->performanceCoachRepository->allWithSearchForDetailsWithOutPaginationCurrentAllocationCount(
                    $performanceCoachId
                ),
                'onSchedule' => PerformanceCoachCallSchedule::query()
                    ->when(
                        !is_null(request('search')),
                        fn(Builder $builder) => $builder->where(function (
                            Builder $query
                        ) {
                            $query
                                ->whereRelation(
                                    'student',
                                    'id',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'email',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'full_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'phone',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                );
                        })
                    )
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
                                $performanceCoachId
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
                    ->when(
                        !is_null(request('search')),
                        fn(Builder $builder) => $builder->where(function (
                            Builder $query
                        ) {
                            $query
                                ->whereRelation(
                                    'student',
                                    'id',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'email',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'full_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'phone',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                );
                        })
                    )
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
                                $performanceCoachId
                            )
                            ->whereNull('call_initiated_on')
                            ->where('overdue_on', '<', today()->format('Y-m-d'))
                    )
                    ->count(),
                'slipped' => PerformanceCoachCallSchedule::query()
                    ->when(
                        !is_null(request('search')),
                        fn(Builder $builder) => $builder->where(function (
                            Builder $query
                        ) {
                            $query
                                ->whereRelation(
                                    'student',
                                    'id',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'email',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'full_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'phone',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                );
                        })
                    )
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
                                $performanceCoachId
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
                    ->when(
                        !is_null(request('search')),
                        fn(Builder $builder) => $builder->where(function (
                            Builder $query
                        ) {
                            $query
                                ->whereRelation(
                                    'student',
                                    'id',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'email',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'full_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhereRelation(
                                    'student',
                                    'phone',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                );
                        })
                    )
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
                                $performanceCoachId
                            )
                            ->whereNull('call_initiated_on')
                            ->where(
                                'overdue_on',
                                '>=',
                                today()->format('Y-m-d')
                            )
                    )
                    ->count(),
                'range' => $this->calculateRangeForCursorForDetail(
                    $performanceCoachId,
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
}

<?php

namespace Modules\PerformanceCoach\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallScheduleSlots;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\PerformanceCoach\Repositories\Interfaces\PerformanceCoachCallRepositoryInterface;
use Modules\Student\Entities\Student;

class PerformanceCoachCallRepository extends BaseRepository implements
    PerformanceCoachCallRepositoryInterface
{
    /**
     * PerformanceCoachCallScheduleRepository constructor.
     *
     * @param PerformanceCoachCallSchedule $model
     */
    public function __construct(PerformanceCoachCallSchedule $model)
    {
        parent::__construct($model);
    }

    /**
     * @param int $performanceCoachId
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearchForDetails(
        int $performanceCoachId,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQueryForDetails(
            $relations,
            $performanceCoachId
        )->paginate($count, $columns, 'cursor');
    }

    private function searchQueryForDetails($relations, $performanceCoachId)
    {
        return $this->model
            ::query()
            ->where(
                fn(Builder $builder) => $builder
                    ->where('status', '=', PerformanceCoachCallSchedule::ACTIVE)
                    ->whereRelation('student', 'status', '=', Student::ACTIVE)
                    ->where('performance_coach_id', '=', $performanceCoachId)
            )
            ->when(
                !is_null(request('callType')) &&
                    request('callType') === 'onSchedule',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query
                        ->whereNotNull('call_initiated_on')
                        ->whereColumn('overdue_on', '>=', 'call_initiated_on')
                )
            )
            ->when(
                !is_null(request('callType')) &&
                    request('callType') === 'missed',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query
                        ->whereNull('call_initiated_on')
                        ->where('overdue_on', '<', today()->format('Y-m-d'))
                )
            )
            ->when(
                !is_null(request('callType')) &&
                    request('callType') === 'slipped',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query
                        ->whereNotNull('call_initiated_on')
                        ->whereColumn('overdue_on', '<', 'call_initiated_on')
                )
            )
            ->when(
                !is_null(request('callType')) &&
                    request('callType') === 'upcoming',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query
                        ->whereNull('call_initiated_on')
                        ->where('overdue_on', '>=', today()->format('Y-m-d'))
                )
            )
            ->when(
                !is_null(request('callType')) &&
                    request('callType') === 'upcoming',
                fn(Builder $builder) => $builder->upcomingWeekCalls(
                    request()->all()
                )
            )
            ->when(
                !is_null(request('callCategory')),
                fn(Builder $builder) => $builder->whereRelation(
                    'category',
                    'name',
                    'LIKE',
                    '%' . request('callCategory') . '%'
                )
            )
            ->when(
                !is_null(request('callSuspended')),
                fn(Builder $builder) => $builder->whereRelation(
                    'suspended_category',
                    'name',
                    'LIKE',
                    '%' . request('callSuspended') . '%'
                )
            )
            ->when(
                !is_null(request('conflictCall')) &&
                    request('conflictCall') == 'Y',
                fn(Builder $builder) => $builder->whereHas(
                    'performanceCoach',
                    fn(Builder $builder) => $builder->whereHas(
                        'blocked_slots',
                        fn(Builder $builder) => $builder->whereExists(function (
                            $query
                        ) {
                            $query
                                ->select(DB::raw(1))
                                ->from('performance_coach_call_schedule_slots')
                                ->whereColumn(
                                    'performance_coach_call_schedule_slots.slot_id',
                                    '=',
                                    'performance_coach_block_slots.slot_id'
                                )
                                ->whereColumn(
                                    'performance_coach_call_schedule_slots.call_id',
                                    '=',
                                    'performance_coach_call_schedules.id'
                                )
                                ->whereColumn(
                                    'performance_coach_call_schedules.overdue_on',
                                    '>=',
                                    'performance_coach_block_slots.start_date'
                                )
                                ->whereColumn(
                                    'performance_coach_call_schedules.overdue_on',
                                    '<=',
                                    'performance_coach_block_slots.end_date'
                                );
                        })
                    )
                )
            )
            ->when(
                !is_null(request('conflictCall')) &&
                    request('conflictCall') == 'N',
                fn(Builder $builder) => $builder->whereHas(
                    'performanceCoach',
                    fn(Builder $builder) => $builder
                        ->whereHas(
                            'blocked_slots',
                            fn(Builder $builder) => $builder->whereExists(
                                function ($query) {
                                    $query
                                        ->select(DB::raw(1))
                                        ->from(
                                            'performance_coach_call_schedule_slots'
                                        )
                                        ->whereColumn(
                                            'performance_coach_call_schedule_slots.slot_id',
                                            '=',
                                            'performance_coach_block_slots.slot_id'
                                        )
                                        ->whereColumn(
                                            'performance_coach_call_schedule_slots.call_id',
                                            '=',
                                            'performance_coach_call_schedules.id'
                                        )
                                        ->whereColumn(
                                            'performance_coach_call_schedules.overdue_on',
                                            '<',
                                            'performance_coach_block_slots.start_date'
                                        )
                                        ->orWhereColumn(
                                            'performance_coach_call_schedules.overdue_on',
                                            '>',
                                            'performance_coach_block_slots.end_date'
                                        );
                                }
                            )
                        )
                        ->orWhereDoesntHave('blocked_slots')
                )
            )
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
                        )
                        ->orWhereRelation(
                            'performanceCoach',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'performanceCoach',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with($relations)
            ->withCount('slots as total_slot')
            ->orderBy('overdue_on')
            ->orderBy(
                PerformanceCoachCallScheduleSlots::select('slot_id')
                    ->whereColumn(
                        'performance_coach_call_schedule_slots.call_id',
                        'performance_coach_call_schedules.id'
                    )
                    ->take(1)
            )
            ->orderBy(
                Student::select('full_name')->whereColumn(
                    'students.id',
                    'performance_coach_call_schedules.student_id'
                )
            );
    }

    /**
     * @param int $performanceCoachId ,
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailsWithOutPaginationCount(
        int $performanceCoachId,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryForDetails(
            $relations,
            $performanceCoachId
        )->count($columns);
    }

    /**
     * @param int $performanceCoachId ,
     * @return int
     */
    public function allWithSearchForDetailsWithOutPaginationCurrentAllocationCount(
        int $performanceCoachId
    ): int {
        return $this->model
            ::query()
            ->where('status', '=', Student::ACTIVE)
            ->whereRelation(
                'performanceCoach',
                'performance_coach_id',
                '=',
                $performanceCoachId
            )
            ->when(
                !is_null(request('allocationType')) &&
                    request('allocationType') === 'currentAllocation',
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereRelation(
                            'performanceCoach',
                            'first_batch_starting_date',
                            '<=',
                            today()->format('Y-m-d')
                        )
                        ->whereRelation(
                            'performanceCoach',
                            'longest_batch_end_date',
                            '>=',
                            today()->format('Y-m-d')
                        );
                })
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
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
            ->count();
    }

    /**
     * @param int $id
     * @param int $performanceCoachId
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailsCountWithNextPageCursor(
        int $id,
        int $performanceCoachId,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryForDetails($relations, $performanceCoachId)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param int $id
     * @param int $performanceCoachId
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailsCountWithPreviousPageCursor(
        int $id,
        int $performanceCoachId,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryForDetails($relations, $performanceCoachId)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param int $performanceCoachId
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailsTotal(
        int $performanceCoachId,
        array $relations = []
    ): int {
        return $this->searchQueryForDetails(
            $relations,
            $performanceCoachId
        )->count();
    }

    /**
     * @param int $performanceCoachId
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearchForDetailss(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQueryForDetailss($relations)->paginate(
            $count,
            $columns,
            'cursor'
        );
    }

    /**
     * @param int $performanceCoachId ,
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailssWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int {
        return PerformanceCoachStudents::query()
            ->where('performance_coach_id', auth()->user()->id)
            // ->where('status', 1)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
            ->count();
    }

    /**
     * @return int
     */
    public function allWithSearchForDetailssWithOutPaginationCurrentAllocationCount(): int
    {
        return PerformanceCoachStudents::query()
            ->where('performance_coach_id', auth()->user()->id)
            ->where('status', 1)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
            ->count();
    }

    /**
     * @return int
     */
    public function allWithSearchForDetailssWithOutPaginationPausedAllocationCount(): int
    {
        return PerformanceCoachStudents::query()
            ->where('performance_coach_id', auth()->user()->id)
            ->where('status', 1)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
            ->whereRelation('student.performanceCoachStartAndPause', function (
                $query
            ) {
                $query->whereIn('status', [
                    PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
                    PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
                ]);
            })
            ->count();
    }

    /**
     * @return int
     */
    public function allWithSearchForDetailssWithOutPaginationRecentlyAddedCount(): int
    {
        return PerformanceCoachStudents::query()
            ->where('performance_coach_id', auth()->user()->id)
            ->where('status', PerformanceCoachStudents::ACTIVE)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
            ->whereNull('last_recently_added_visit')
            ->count();
    }

    private function searchQueryForDetailss($relations)
    {
        return PerformanceCoachStudents::query()
            ->where('performance_coach_id', auth()->user()->id)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
            ->when(
                !is_null(request('allocationType')) &&
                    request('allocationType') === 'currentAllocation',
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->where(
                        'status',
                        '=',
                        PerformanceCoachStudents::ACTIVE
                    );
                })
            )
            ->when(
                !is_null(request('allocationType')) &&
                    request('allocationType') === 'recentlyAdded',
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereNull('last_recently_added_visit')
                        ->where('status', PerformanceCoachStudents::ACTIVE);
                })
            )
            ->when(
                !is_null(request('allocationType')) &&
                    request('allocationType') === 'pauseAllocation',
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->whereRelation(
                        'student.performanceCoachStartAndPause',
                        function ($query) {
                            $query->whereIn('status', [
                                PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
                                PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
                            ]);
                        }
                    );
                })
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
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
            ->with($relations)
            ->orderByDesc('created_at');
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCountss(
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryForDetailss($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursorss(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryForDetailss($relations)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursorss(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryForDetailss($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param $callType
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearchForDetailsss(
        $callType,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQueryForDetailsss($relations, $callType)->paginate(
            $count,
            $columns,
            'cursor'
        );
    }

    /**
     * @return int
     */
    public function allWithSearchForDetailsssWithOutPaginationCount(): int
    {
        return PerformanceCoachStudents::query()
            ->where('performance_coach_id', auth()->user()->id)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
            ->count();
    }

    /**
     * @return int
     */
    public function allWithSearchForDetailsssWithOutPaginationCurrentAllocationCount(): int
    {
        return PerformanceCoachStudents::query()
            ->where('performance_coach_id', auth()->user()->id)
            ->where('status', 1)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
            ->count();
    }

    /**
     * @return int
     */
    public function allWithSearchForDetailsssWithOutPaginationRecentlyAddedCount(): int
    {
        return PerformanceCoachStudents::query()
            ->where('performance_coach_id', auth()->user()->id)
            ->where('status', PerformanceCoachStudents::ACTIVE)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
            ->whereNull('last_recently_added_visit')
            ->count();
    }

    /**
     * @return int
     */
    public function allWithSearchForDetailsssWithOutPaginationPausedAllocationCount(): int
    {
        return PerformanceCoachStudents::query()
            ->where('performance_coach_id', auth()->user()->id)
            ->where('status', PerformanceCoachStudents::ACTIVE)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
            ->count();
    }

    private function searchQueryForDetailsss($relations, $callType)
    {
        return $this->model
            ::query()
            ->where(
                fn(Builder $builder) => $builder
                    ->where('status', '=', PerformanceCoachCallSchedule::ACTIVE)
                    ->whereRelation('student', 'status', '=', Student::ACTIVE)
                    ->where('performance_coach_id', '=', auth()->user()->id)
            )
            ->when(
                !is_null($callType) && $callType === 'onSchedule',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->onSchedule()
                )
            )
            ->when(
                !is_null($callType) && $callType === 'missed',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->missedCall()
                )
            )
            ->when(
                !is_null($callType) && $callType === 'slipped',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->slippedCall()
                )
            )
            ->when(
                !is_null($callType) && $callType === 'upcoming',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->upcomingCall()
                )
            )
            ->when(
                !is_null($callType) && $callType === 'upcoming',
                fn(Builder $builder) => $builder->upcomingWeekCalls(
                    request()->all()
                )
            )
            ->when(
                !is_null(request('callCategory')),
                fn(Builder $builder) => $builder->whereRelation(
                    'category',
                    'name',
                    'LIKE',
                    '%' . request('callCategory') . '%'
                )
            )
            ->when(
                !is_null(request('callSuspended')),
                fn(Builder $builder) => $builder->whereRelation(
                    'suspended_category',
                    'name',
                    'LIKE',
                    '%' . request('callSuspended') . '%'
                )
            )
            ->when(
                !is_null(request('conflictCall')) &&
                    request('conflictCall') == 'Y',
                fn(Builder $builder) => $builder->whereHas(
                    'performanceCoach',
                    fn(Builder $builder) => $builder->whereHas(
                        'blocked_slots',
                        fn(Builder $builder) => $builder->whereExists(function (
                            $query
                        ) {
                            $query
                                ->select(DB::raw(1))
                                ->from('performance_coach_call_schedule_slots')
                                ->whereColumn(
                                    'performance_coach_call_schedule_slots.slot_id',
                                    '=',
                                    'performance_coach_block_slots.slot_id'
                                )
                                ->whereColumn(
                                    'performance_coach_call_schedule_slots.call_id',
                                    '=',
                                    'performance_coach_call_schedules.id'
                                )
                                ->whereColumn(
                                    'performance_coach_call_schedules.overdue_on',
                                    '>=',
                                    'performance_coach_block_slots.start_date'
                                )
                                ->whereColumn(
                                    'performance_coach_call_schedules.overdue_on',
                                    '<=',
                                    'performance_coach_block_slots.end_date'
                                );
                        })
                    )
                )
            )
            ->when(
                !is_null(request('conflictCall')) &&
                    request('conflictCall') == 'N',
                fn(Builder $builder) => $builder->whereHas(
                    'performanceCoach',
                    fn(Builder $builder) => $builder
                        ->whereHas(
                            'blocked_slots',
                            fn(Builder $builder) => $builder->whereExists(
                                function ($query) {
                                    $query
                                        ->select(DB::raw(1))
                                        ->from(
                                            'performance_coach_call_schedule_slots'
                                        )
                                        ->whereColumn(
                                            'performance_coach_call_schedule_slots.slot_id',
                                            '=',
                                            'performance_coach_block_slots.slot_id'
                                        )
                                        ->whereColumn(
                                            'performance_coach_call_schedule_slots.call_id',
                                            '=',
                                            'performance_coach_call_schedules.id'
                                        )
                                        ->whereColumn(
                                            'performance_coach_call_schedules.overdue_on',
                                            '<',
                                            'performance_coach_block_slots.start_date'
                                        )
                                        ->orWhereColumn(
                                            'performance_coach_call_schedules.overdue_on',
                                            '>',
                                            'performance_coach_block_slots.end_date'
                                        );
                                }
                            )
                        )
                        ->orWhereDoesntHave('blocked_slots')
                )
            )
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
            ->with($relations)
            ->withCount('slots as total_slot')
            ->orderBy('overdue_on')
            ->orderBy(
                Student::select('full_name')->whereColumn(
                    'students.id',
                    'performance_coach_call_schedules.student_id'
                )
            );
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCountsss(
        $callType,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryForDetailsss($relations, $callType)->count(
            $columns
        );
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursorsss(
        $callType,
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryForDetailsss($relations, $callType)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursorsss(
        $callType,
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryForDetailsss($relations, $callType)
            ->where('id', '<=', $id)
            ->count($columns);
    }
}

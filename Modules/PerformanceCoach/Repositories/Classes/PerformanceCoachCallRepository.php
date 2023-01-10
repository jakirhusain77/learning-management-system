<?php

namespace Modules\PerformanceCoach\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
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
     * @return CursorPaginator
     */
    public function allWithSearchForDetails(
        int $performanceCoachId,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQueryForDetails(
            $relations,
            $performanceCoachId
        )->cursorPaginate($count, $columns);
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
            ->orderBy('id', 'ASC')
            ->latest();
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
     * @return CursorPaginator
     */
    public function allWithSearchForDetailss(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQueryForDetailss(
            $relations,
        )->cursorPaginate($count, $columns);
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
        return PerformanceCoachStudents
                    ::query()
                    ->where('performance_coach_id', auth()->user()->id)
                    ->where('status', 1)
                    ->whereRelation(
                        'student',
                        'status',
                        '=',
                        Student::ACTIVE
                    )
                    ->count();
    }

    /**
     * @return int
     */
    public function allWithSearchForDetailssWithOutPaginationCurrentAllocationCount(
    ): int {
        return PerformanceCoachStudents
                    ::query()
                    ->where('performance_coach_id', auth()->user()->id)
                    ->where('status', 1)
                    ->whereRelation(
                        'student',
                        'status',
                        '=',
                        Student::ACTIVE
                    )
                    ->where('first_batch_starting_date', '<=', now())
                    ->where('longest_batch_end_date', '>=', now())
                    ->count();
    }

    /**
     * @return int
     */
    public function allWithSearchForDetailssWithOutPaginationRecentlyAddedCount(
        ): int {
            return PerformanceCoachStudents
                    ::query()
                    ->where('performance_coach_id', auth()->user()->id)
                    ->where('status', 1)
                    ->whereRelation(
                        'student',
                        'status',
                        '=',
                        Student::ACTIVE
                    )
                    ->where('created_at', '>', auth()->user()->last_login)
                    ->count();
        }

    private function searchQueryForDetailss($relations)
    {
        return PerformanceCoachStudents
            ::query()
            ->where('performance_coach_id', auth()->user()->id)
            ->where('status', 1)
            ->whereRelation(
                'student',
                'status',
                '=',
                Student::ACTIVE
            )
            ->when(
                !is_null(request('allocationType')) &&
                    request('allocationType') === 'currentAllocation',
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'first_batch_starting_date',
                            '<=',
                            today()->format('Y-m-d')
                        )
                        ->where(
                            'longest_batch_end_date',
                            '>=',
                            today()->format('Y-m-d')
                        );
                })
            )
            ->when(
                !is_null(request('allocationType')) &&
                    request('allocationType') === 'recentlyAdded',
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('created_at', '>', auth()->user()->last_login);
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
            ->latest('id');
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCountss(
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQueryForDetailss($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursorss(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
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
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQueryForDetailss($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param int $performanceCoachId
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearchForDetailsss(
        $callType,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQueryForDetailsss(
            $relations, $callType
        )->cursorPaginate($count, $columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailsssWithOutPaginationCount(
        $callType,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return PerformanceCoachStudents
                    ::query()
                    ->where('performance_coach_id', auth()->user()->id)
                    ->where('status', 1)
                    ->whereRelation(
                        'student',
                        'status',
                        '=',
                        Student::ACTIVE
                    )
                    ->count();
    }

    /**
     * @return int
     */
    public function allWithSearchForDetailsssWithOutPaginationCurrentAllocationCount(
        $callType,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return PerformanceCoachStudents
            ::query()
            ->where('performance_coach_id', auth()->user()->id)
            ->where('status', 1)
            ->whereRelation(
                'student',
                'status',
                '=',
                Student::ACTIVE
            )
            ->where('first_batch_starting_date', '<=', now())
            ->where('longest_batch_end_date', '>=', now())
            ->count();
    }

    /**
     * @return int
     */
    public function allWithSearchForDetailsssWithOutPaginationRecentlyAddedCount(
        $callType,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return PerformanceCoachStudents
                    ::query()
                    ->where('performance_coach_id', auth()->user()->id)
                    ->where('status', 1)
                    ->whereRelation(
                        'student',
                        'status',
                        '=',
                        Student::ACTIVE
                    )
                    ->where('created_at', '>', auth()->user()->last_login)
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
                !is_null($callType) &&
                    $callType == 'onSchedule',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query
                        ->whereNotNull('call_initiated_on')
                        ->whereColumn('overdue_on', '>=', 'call_initiated_on')
                )
            )
            ->when(
                !is_null($callType) &&
                    $callType == 'missed',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query
                        ->whereNull('call_initiated_on')
                        ->where('overdue_on', '<', today()->format('Y-m-d'))
                )
            )
            ->when(
                !is_null($callType) &&
                    $callType == 'slipped',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query
                        ->whereNotNull('call_initiated_on')
                        ->whereColumn('overdue_on', '<', 'call_initiated_on')
                )
            )
            ->when(
                !is_null($callType) &&
                    $callType == 'upcoming',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query
                        ->whereNull('call_initiated_on')
                        ->where('overdue_on', '>=', today()->format('Y-m-d'))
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
            ->orderBy('id', 'ASC')
            ->latest();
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
    ): int
    {
        return $this->searchQueryForDetailsss($relations, $callType)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursorsss(
        $callType,
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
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
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQueryForDetailsss($relations, $callType)
            ->where('id', '<=', $id)
            ->count($columns);
    }
}

<?php

namespace Modules\PerformanceCoach\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\PerformanceCoach\Repositories\Interfaces\StudentForPerformanceCoachRepositoryInterface;
use Modules\Student\Entities\Student;

class StudentForPerformanceCoachRepository extends BaseRepository implements
    StudentForPerformanceCoachRepositoryInterface
{
    /**
     * StudentRepository constructor.
     *
     * @param Student $model
     */
    public function __construct(Student $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->where('status', '=', Student::ACTIVE)
            ->when(
                !is_null(request('course')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereIn('course_id', request('course'));
                    }
                )
            )
            ->when(
                !is_null(request('batch')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereIn('batch_id', request('batch'));
                    }
                )
            )
            ->when(
                !is_null(request('batchAccess')) &&
                    request('batchAccess') === 'Y',
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereNotNull('batch_id');
                    }
                )
            )
            ->when(
                !is_null(request('batchAccess')) &&
                    request('batchAccess') === 'N',
                fn(Builder $builder) => $builder
                    ->whereHas('enrollments')
                    ->whereNotIn(
                        'students.id',
                        Enrollment::query()
                            ->select('student_id')
                            ->distinct()
                            ->whereNotNull('batch_id')
                    )
            )
            ->when(
                request('startDate') && request('startDate') !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make(request('startDate'))?->format(
                        'Y-m-d 00:00:01'
                    );
                    if (request('endDate') && request('endDate') !== '') {
                        return $builder->whereBetween('created_at', [
                            $dateFrom,
                            Carbon::make(request('endDate'))?->format('Y-m-d 23:59:59')
                        ]);
                    }

                    return $builder->where('created_at', '>=', $dateFrom);
                }
            )
            ->when(
                request('endDate') &&
                    request('endDate') !== '' &&
                    !request('startDate'),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<=',
                    Carbon::make(request('endDate'))?->format('Y-m-d')
                )
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'phone',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with($relations)
            ->orderByDesc(
                Enrollment::query()->select('enrollments.created_at')->whereColumn('enrollments.student_id', 'students.id')->latest()->take(1));
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param $relations
     * @return int
     */
    public function allWithSearchTotal($relations = []): int
    {
        return $this->searchQuery($relations)->count();
    }

    /**
     * @param $relations
     * @return int
     */
    public function allWithSearchTotalPcAssigned($relations = []): int
    {
        return $this->searchQuery($relations)
            ->whereHas('performanceCoach')
            ->count();
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection {
        return $this->searchQuery($relations)->get($columns);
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
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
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
        return PerformanceCoachStudents
                    ::query()
                    ->where('performance_coach_id', $performanceCoachId)
                    ->where('status', 1)
                    ->whereRelation(
                        'student',
                        'status',
                        '=',
                        Student::ACTIVE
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
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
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
}

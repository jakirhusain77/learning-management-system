<?php

namespace Modules\PerformanceCoach\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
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
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQuery($relations)->paginate(
            $count,
            $columns,
            'cursor'
        );
    }

    private function searchQuery($relations)
    {
        return Student::query()
            ->where('status', '=', Student::ACTIVE)
            ->whereRelation('enrollments', 'status', '=', Enrollment::ACTIVE)
            ->when(
                !is_null(request('course')) && !is_null(request('batch')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder
                            ->whereNull('package_id')
                            ->whereIn('course_id', request('course'))
                            ->whereIn('batch_id', request('batch'));
                    }
                )
            )
            ->when(
                !is_null(request('performanceCoachingStatus')),
                fn(Builder $builder) => $builder->whereHas(
                    'performanceCoachStartAndPause',
                    function (Builder $builder) {
                        $builder->whereIn(
                            'status',
                            request('performanceCoachingStatus')
                        );
                    }
                )
            )
            ->when(
                !is_null(request('performanceCoachingTabStatus')) &&
                    request('performanceCoachingTabStatus') != 0,
                fn(Builder $builder) => $builder->whereHas(
                    'performanceCoachStartAndPause',
                    function (Builder $builder) {
                        $builder->where(
                            'status',
                            request('performanceCoachingTabStatus')
                        );
                    }
                )
            )
            ->when(
                !is_null(request('batch')) && is_null(request('course')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder
                            ->whereNull('package_id')
                            ->whereIn('batch_id', request('batch'));
                    }
                )
            )
            ->when(
                !is_null(request('course')),
                fn(Builder $builder) => $builder->whereRelation(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereIn('course_id', request('course'));
                    }
                )
            )
            ->when(
                !is_null(request('batch')),
                fn(Builder $builder) => $builder->whereRelation(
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
                fn(Builder $builder) => $builder->whereDoesntHave(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereNotNull('batch_id');
                    }
                )
            )
            ->when(
                !is_null(request('excludedCourse')),
                fn(Builder $builder) => $builder->whereDoesntHave(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereIn(
                            'course_id',
                            request('excludedCourse')
                        );
                    }
                )
            )
            ->when(
                request('startDate') && request('startDate') !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make(request('startDate'))?->format(
                        'Y-m-d 00:00:01'
                    );
                    if (request('endDate') && request('endDate') !== '') {
                        return $builder->whereRelation('enrollments', function (
                            Builder $builder
                        ) use ($dateFrom) {
                            $builder->whereBetween('created_at', [
                                $dateFrom,
                                Carbon::make(request('endDate'))?->format(
                                    'Y-m-d 23:59:59'
                                )
                            ]);
                        });
                    }

                    return $builder->whereRelation(
                        'enrollments',
                        'created_at',
                        '>=',
                        $dateFrom
                    );
                }
            )
            ->when(
                request('endDate') &&
                    request('endDate') !== '' &&
                    !request('startDate'),
                fn(Builder $builder) => $builder->whereRelation(
                    'enrollments',
                    'created_at',
                    '<=',
                    Carbon::make(request('endDate'))?->format('Y-m-d')
                )
            )
            ->when(
                request('pcAllocate') && request('pcAllocate') === 'Y',
                fn(Builder $builder) => $builder->whereRelation(
                    'performanceCoach',
                    'status',
                    '=',
                    PerformanceCoachStudents::ACTIVE
                )
            )
            ->when(
                request('pcAllocate') && request('pcAllocate') === 'N',
                fn(Builder $builder) => $builder->where(function (
                    Builder $builder
                ) {
                    $builder->whereNotIn(
                        'students.id',
                        PerformanceCoachStudents::query()
                            ->select('student_id')
                            ->distinct()
                            ->where('status', PerformanceCoachStudents::ACTIVE)
                    );
                })
            )
            ->when(
                !is_null(request('batchMigrate')) &&
                    request('batchMigrate') === 'Y',
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder
                            ->where('status', Enrollment::ACTIVE)
                            ->where(
                                'is_batch_migrated',
                                Enrollment::BATCH_MIGRATED
                            );
                    }
                )
            )
            ->when(
                !is_null(request('batchMigrate')) &&
                    request('batchMigrate') === 'N',
                fn(Builder $builder) => $builder
                    ->whereHas('enrollments')
                    ->whereNotIn(
                        'students.id',
                        Enrollment::query()
                            ->select('student_id')
                            ->distinct()
                            ->where('status', Enrollment::ACTIVE)
                            ->where(
                                'is_batch_migrated',
                                Enrollment::BATCH_MIGRATED
                            )
                    )
            )
            ->when(
                !is_null(request('pc')),
                fn(Builder $builder) => $builder->whereHas(
                    'performanceCoaches',
                    function (Builder $builder) {
                        $builder
                            ->where('status', PerformanceCoachStudents::ACTIVE)
                            ->whereIn('performance_coach_id', request('pc'));
                    }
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
            ->orderByDesc(
                Enrollment::query()
                    ->select('created_at')
                    ->whereColumn('students.id', 'enrollments.student_id')
                    ->latest('created_at')
                    ->take(1)
            )
            ->with($relations);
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
        return $this->searchQuery($relations)
            ->get($columns)
            ->count();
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
            ->get($columns)
            ->count();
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
            ->get('id')
            ->count();
    }

    /**
     * @param $relations
     * @return int
     */
    public function allWithSearchTotal($relations = []): int
    {
        return $this->searchQuery($relations)
            ->get()
            ->count();
    }

    /**
     * @return int
     */
    public function allWithSearchTotalPcAssigned(): int
    {
        return $this->searchQuery([])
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
            ->whereRelation('enrollments', 'status', '=', Enrollment::ACTIVE)
            ->whereRelation(
                'performanceCoaches',
                fn(Builder $builder) => $builder
                    ->where('performance_coach_id', $performanceCoachId)
                    ->where('status', PerformanceCoachStudents::ACTIVE)
            )
            ->when(
                !is_null(request('allocationType')) &&
                    request('allocationType') === 'pauseAllocation',
                fn(Builder $builder) => $builder
                    ->whereRelation(
                        'performanceCoach',
                        fn(Builder $builder) => $builder
                            ->where('performance_coach_id', $performanceCoachId)
                            ->where('status', PerformanceCoachStudents::ACTIVE)
                    )
                    ->whereRelation('performanceCoachStartAndPause', function (
                        $query
                    ) {
                        $query->whereIn('status', [
                            PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
                            PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
                        ]);
                    })
            )
            ->when(
                !is_null(request('allocationType')) &&
                    request('allocationType') === 'currentAllocation',
                fn(Builder $builder) => $builder->where(function ($query) use (
                    $performanceCoachId
                ) {
                    $query->whereRelation(
                        'performanceCoach',
                        fn(Builder $builder) => $builder
                            ->where('performance_coach_id', $performanceCoachId)
                            ->where('status', PerformanceCoachStudents::ACTIVE)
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
        return PerformanceCoachStudents::query()
            ->where('performance_coach_id', $performanceCoachId)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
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
                fn(Builder $builder) => $builder
                    ->where('performance_coach_id', $performanceCoachId)
                    ->where('status', PerformanceCoachStudents::ACTIVE)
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
     * @param int $performanceCoachId ,
     * @return int
     */
    public function allWithSearchForDetailsWithOutPaginationPauseAllocationCount(
        int $performanceCoachId
    ): int {
        return $this->searchQueryForDetails([], $performanceCoachId)
            ->whereRelation('performanceCoachStartAndPause', function ($query) {
                $query->whereIn('status', [
                    PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
                    PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
                ]);
            })
            ->count();
    }

    /**
     * @param int $performanceCoachId ,
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailsWithOutPaginationCountForPagination(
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
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchStudentPauseCount(
        array $columns = ['*'],
        array $relations = [],
        int|null $performanceCoachingTabStatus
    ): int {
        if ($performanceCoachingTabStatus == 3) {
            return $this->searchQuery($relations)
                ->whereRelation(
                    'performanceCoachStartAndPause',
                    'status',
                    '=',
                    PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN
                )
                ->count();
        } else {
            return Student::query()
                ->where('status', '=', Student::ACTIVE)
                ->whereHas(
                    'enrollments',
                    fn(Builder $builder) => $builder->where(
                        'status',
                        Enrollment::ACTIVE
                    )
                )
                ->whereRelation(
                    'performanceCoachStartAndPause',
                    'status',
                    '=',
                    PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN
                )
                ->count();
        }
    }

    public function allWithSearchRequestStudentPauseCount(
        array $columns = ['*'],
        array $relations = [],
        int|null $performanceCoachingTabStatus
    ): int {
        if ($performanceCoachingTabStatus == 1) {
            return $this->searchQuery($relations)
                ->whereRelation(
                    'performanceCoachStartAndPause',
                    'status',
                    '=',
                    PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE
                )
                ->count();
        } else {
            return Student::query()
                ->where('status', '=', Student::ACTIVE)
                ->whereHas(
                    'enrollments',
                    fn(Builder $builder) => $builder->where(
                        'status',
                        Enrollment::ACTIVE
                    )
                )
                ->whereRelation(
                    'performanceCoachStartAndPause',
                    'status',
                    '=',
                    PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE
                )
                ->count();
        }
    }

    public function allWithSearchStudentResumeCount(
        array $columns = ['*'],
        array $relations = [],
        int|null $performanceCoachingTabStatus
    ): int {
        if ($performanceCoachingTabStatus == 4) {
            return $this->searchQuery($relations)
                ->whereRelation(
                    'performanceCoachStartAndPause',
                    'status',
                    '=',
                    PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
                )
                ->count();
        } else {
            return Student::query()
                ->where('status', '=', Student::ACTIVE)
                ->whereHas(
                    'enrollments',
                    fn(Builder $builder) => $builder->where(
                        'status',
                        Enrollment::ACTIVE
                    )
                )
                ->whereRelation(
                    'performanceCoachStartAndPause',
                    'status',
                    '=',
                    PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
                )
                ->count();
        }
    }

    /**
     *  Get Student Count which have active enrollments
     */
    public function getAllStudentCount(): int
    {
        return Student::query()
            ->where('status', '=', Student::ACTIVE)
            ->whereHas(
                'enrollments',
                fn(Builder $builder) => $builder->where(
                    'status',
                    Enrollment::ACTIVE
                )
            )
            ->count();
    }
}

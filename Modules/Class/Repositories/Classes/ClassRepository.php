<?php

namespace Modules\Class\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Entities\ClassParticipants;
use Modules\Class\Entities\ZoomUsers;
use Modules\Class\Repositories\Interfaces\ClassRepositoryInterface;

class ClassRepository extends BaseRepository implements ClassRepositoryInterface
{
    /**
     *
     * @param Classes $model
     * @param ClassOccurranceDate $model2
     * @param ClassParticipants $model3
     * @param ZoomUsers $zoom_model
     */
    public function __construct(
        Classes $model,
        ClassOccurranceDate $model2,
        ClassParticipants $model3,
        ZoomUsers $zoom_model
    ) {
        $this->model = $model;
        $this->model2 = $model2;
        $this->model3 = $model3;
        $this->zoom_model = $zoom_model;
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getZoomUsers(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->zoom_model
            ::query()
            ->latest()
            ->get(['id', 'first_name', 'last_name', 'email']);
    }

    /**
     * @param $id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function checkZoomUsers(
        $email,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->zoom_model
            ::query()
            ->where('email', 'LIKE', $email)
            ->count();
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
     * @param string $class_start
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        string $class_start,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('class_start', '>=', $class_start)
            ->count($columns);
    }

    /**
     * @param string $class_start
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        string $class_start,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('class_start', '<=', $class_start)
            ->count($columns);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchWithOutPgination(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->searchQuery($relations)->get($columns);
    }

    private function searchQuery($relations)
    {
        return $this->model2
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereRelation(
                            'classes',
                            'class_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                                'classExpert',
                                'expert_name',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                                'classHost',
                                'host_name',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                                'classTopicAndType',
                                'topic',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereHas(
                                'classCourse',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'course',
                                    'course_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                            )
                        );
                })
            )
            ->when(
                !is_null(request('min_date')) && !is_null(request('max_date')),
                fn(Builder $builder) => $builder->whereBetween('class_start', [
                    date('Y-m-d', strtotime(request('min_date'))) . ' 00:00:00',
                    date('Y-m-d', strtotime(request('max_date'))) . ' 23:59:59'
                ])
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->where(
                        'status',
                        request('status')
                    )
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->WhereHas(
                        'classCourse',
                        fn(Builder $builder) => $builder->whereRelation(
                            'course',
                            fn(Builder $builder) => $builder->whereIn(
                                'id',
                                request('course_id')
                            )
                        )
                    )
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->WhereHas(
                        'classPackage',
                        fn(Builder $builder) => $builder->whereRelation(
                            'package',
                            fn(Builder $builder) => $builder->whereIn(
                                'id',
                                request('package_id')
                            )
                        )
                    )
                )
            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $query) => $query->whereHas(
                        'classCourse',
                        function (Builder $query) {
                            $query->whereHas('classCourseBatch', function (
                                Builder $query
                            ) {
                                $query->whereHas(
                                    'batch',
                                    fn(Builder $query) => $query->whereIn(
                                        'id',
                                        request('batch_id')
                                    )
                                );
                            });
                        }
                    )
                )
            )
            ->when(
                !is_null(request('class_time')) && request('class_time') == 'F',
                fn(Builder $builder) => $builder->where(
                    'class_start',
                    '>=',
                    date('Y-m-d H:i:s')
                )
            )
            ->when(
                !is_null(request('class_time')) && request('class_time') == 'P',
                fn(Builder $builder) => $builder->where(
                    'class_start',
                    '<=',
                    date('Y-m-d H:i:s')
                )
            )
            ->with($relations)
            ->withCount([
                'classParticipants as attended_participants' => function (
                    Builder $builder
                ) {
                    $builder->where('is_attended', ClassParticipants::ATTENDED);
                },
                'classParticipants as absent_participants' => function (
                    Builder $builder
                ) {
                    $builder->where('is_attended', ClassParticipants::ABSENT);
                },
                'classParticipants as pending_participants' => function (
                    Builder $builder
                ) {
                    $builder->where('is_attended', ClassParticipants::PENDING);
                }
            ])
            ->latest('class_start');
    }

    /**
     * @param $class_id
     * @param $date
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allClassDetailsWithSearch(
        $class_id,
        $date,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQueryClassDetails(
            $relations,
            $class_id,
            $date
        )->cursorPaginate($count, $columns);
    }

    /**
     * @param $class_id
     * @param $date
     * @param array $relations
     * @return mixed
     */
    public function allClassDetailsWithSearchTotal(
        $class_id,
        $date,
        array $relations = []
    ): mixed {
        return $this->searchQueryClassDetails(
            $relations,
            $class_id,
            $date
        )->count();
    }

    /**
     * @param $class_id
     * @param $date
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function allClassDetailsWithSearchWithOutPgination(
        $class_id,
        $date,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->searchQueryClassDetails(
            $relations,
            $class_id,
            $date
        )->get($columns);
    }

    private function searchQueryClassDetails($relations, $class_id, $date)
    {
        return $this->model3
            ::query()
            ->where('class_id', $class_id)
            ->where('classDate', $date)
            ->whereRelation('classes', 'status', Classes::ONN)
            ->when(
                !is_null(request('csat_filled_up')),
                fn(Builder $builder) => $builder->where(
                    'filled_up_csat',
                    request('csat_filled_up')
                )
            )
            ->when(
                !is_null(request('is_attended')),
                fn(Builder $builder) => $builder->where(
                    'is_attended',
                    request('is_attended')
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getCancelledClass(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->searchQuery($relations)
            ->WhereHas(
                'classes',
                fn(Builder $builder) => $builder->where('status', Classes::OF)
            )
            ->count();
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getUpcomingClass(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->searchQuery($relations)
            ->where('class_start', '>=', date('Y-m-d H:i:s'))
            ->WhereHas(
                'classes',
                fn(Builder $builder) => $builder->where('status', Classes::ONN)
            )
            ->count();
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getCompletedClass(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->searchQuery($relations)
            ->where('class_start', '<', date('Y-m-d H:i:s'))
            ->WhereHas(
                'classes',
                fn(Builder $builder) => $builder->where('status', Classes::ONN)
            )
            ->count();
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getRescheduledClass(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->searchQuery($relations)
            ->WhereHas(
                'classes',
                fn(Builder $builder) => $builder->where(
                    'schedule_changed',
                    Classes::ONN
                )
            )
            ->count();
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getTotalStudent(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->searchQueryStudentCount($relations)
            ->WhereRelation('classes', 'status', Classes::ONN)
            ->count();
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getTotalAttendedStudent(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->searchQueryStudentCount($relations)
            ->WhereRelation('classes', 'status', Classes::ONN)
            ->where('is_attended', ClassParticipants::ATTENDED)
            ->count();
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getTotalAbsentStudent(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->searchQueryStudentCount($relations)
            ->WhereRelation('classes', 'status', Classes::ONN)
            ->where('is_attended', ClassParticipants::ABSENT)
            ->count();
    }

    private function searchQueryStudentCount($relations)
    {
        return $this->model3
            ::query()
            ->when(
                !is_null(request('csat_filled_up')),
                fn(Builder $builder) => $builder->where(
                    'filled_up_csat',
                    request('csat_filled_up')
                )
            )
            ->when(
                !is_null(request('is_attended')),
                fn(Builder $builder) => $builder->where(
                    'is_attended',
                    request('is_attended')
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('min_date')) && !is_null(request('max_date')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->whereBetween(
                        'created_at',
                        [
                            date('Y-m-d', strtotime(request('min_date'))) .
                            ' 00:00:00',
                            date('Y-m-d', strtotime(request('max_date'))) .
                            ' 23:59:59'
                        ]
                    )
                )
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->where(
                        'status',
                        request('status')
                    )
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->WhereHas(
                        'classCourse',
                        fn(Builder $builder) => $builder->whereRelation(
                            'course',
                            fn(Builder $builder) => $builder->whereIn(
                                'id',
                                request('course_id')
                            )
                        )
                    )
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->WhereHas(
                        'classPackage',
                        fn(Builder $builder) => $builder->whereRelation(
                            'package',
                            fn(Builder $builder) => $builder->whereIn(
                                'id',
                                request('package_id')
                            )
                        )
                    )
                )
            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $query) => $query->whereHas(
                        'classCourse',
                        function (Builder $query) {
                            $query->whereHas('classCourseBatch', function (
                                Builder $query
                            ) {
                                $query->whereHas(
                                    'batch',
                                    fn(Builder $query) => $query->whereIn(
                                        'id',
                                        request('batch_id')
                                    )
                                );
                            });
                        }
                    )
                )
            )
            ->with($relations)
            ->latest();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchClassesWithArray(array $columns = ['*']): Collection
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->whereIn(
                    'id',
                    request('search')
                )
            )
            ->get($columns);
    }

    /**
     * @param mixed $class_id
     * @param mixed $date
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function classDetailsWithOutPaginationCount(
        mixed $class_id,
        mixed $date,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryClassDetails(
            $relations,
            $class_id,
            $date
        )->count($columns);
    }

    /**
     * @param int $id
     * @param mixed $class_id
     * @param mixed $date
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function classDetailsCountWithNextPageCursor(
        int $id,
        mixed $class_id,
        mixed $date,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryClassDetails($relations, $class_id, $date)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param int $id
     * @param mixed $class_id
     * @param mixed $date
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function classDetailsCountWithPreviousPageCursor(
        int $id,
        mixed $class_id,
        mixed $date,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryClassDetails($relations, $class_id, $date)
            ->where('id', '<=', $id)
            ->count($columns);
    }
}

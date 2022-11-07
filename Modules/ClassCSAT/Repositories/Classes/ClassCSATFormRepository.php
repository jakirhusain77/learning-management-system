<?php

namespace Modules\ClassCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Class\Entities\Classes;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormRepositoryInterface;

class ClassCSATFormRepository extends BaseRepository implements
    ClassCSATFormRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param ClassCSATForm $model
     */
    public function __construct(ClassCSATForm $model)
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
        int   $count = 15
    ): CursorPaginator
    {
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
    ): int
    {
        return $this->searchQuery($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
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
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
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

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->WhereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereHas(
                            'class_occurance_date',
                            fn(Builder $query) => $query->whereHas(
                                'classes',
                                fn(Builder $query) => $query->whereHas(
                                    'classCourse',
                                    fn(Builder $query) => $query->whereHas(
                                        'course',
                                        fn(Builder $query) => $query->where(
                                            'course_name',
                                            'LIKE',
                                            '%' . request('search') . '%'

                                        )
                                    )
                                )
                            )
                        )
                        ->orWhereHas(
                            'class_occurance_date',
                            fn(Builder $query) => $query->whereHas(
                                'classes',
                                fn(Builder $query) => $query->whereHas(
                                    'classPackage',
                                    fn(Builder $query) => $query->whereHas(
                                        'package',
                                        fn(Builder $query) => $query->where(
                                            'name',
                                            'LIKE',
                                            '%' . request('search') . '%'

                                        )
                                    )
                                )
                            )
                        )
                        ->orWhereHas(
                            'class_occurance_date',
                            fn(Builder $query) => $query->whereHas(
                                'classes',
                                fn(Builder $query) => $query->whereHas(
                                    'classCourse',
                                    fn(Builder $query) => $query->whereHas(
                                        'classCourseBatch',
                                        fn(Builder $query) => $query->whereHas(
                                            'batch',
                                            fn(Builder $query) => $query->where(
                                                'batch_date',
                                                'LIKE',
                                                '%' . request('search') . '%'
                                            )
                                        )
                                    )
                                )
                            )
                        )
                        ->orWhereHas(
                            'class_occurance_date',
                            fn(Builder $query) => $query->whereRelation(
                                'classes',
                                'id',
                                request('search')
                            )
                        );
                })
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $query) => $query->whereHas(
                    'class_occurance_date',
                    fn(Builder $query) => $query->whereHas(
                        'classes',
                        fn(Builder $query) => $query->whereHas(
                            'classCourse',
                            fn(Builder $query) => $query->whereHas(
                                'course',
                                fn(Builder $query) => $query->whereIn(
                                    'id',
                                    request('course_id')
                                )
                            )
                        )
                    )
                )
            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $query) => $query->whereHas(
                    'class_occurance_date',
                    fn(Builder $query) => $query->whereHas(
                        'classes',
                        fn(Builder $query) => $query->whereHas(
                            'classCourse',
                            fn(Builder $query) => $query->whereHas(
                                'classCourseBatch',
                                fn(Builder $query) => $query->whereHas(
                                    'batch',
                                    fn(Builder $query) => $query->whereIn(
                                        'id',
                                        request('batch_id')
                                    )
                                )
                            )
                        )
                    )
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $query) => $query->whereHas(
                    'class_occurance_date',
                    fn(Builder $query) => $query->whereHas(
                        'classes',
                        fn(Builder $query) => $query->whereHas(
                            'classPackage',
                            fn(Builder $query) => $query->whereHas(
                                'package',
                                fn(Builder $query) => $query->whereIn(
                                    'id',
                                    request('package_id')
                                )
                            )
                        )
                    )
                )
            )
            ->when(
                !is_null(request('class_id')),
                fn(Builder $query) => $query->whereHas(
                    'class_occurance_date',
                    fn(Builder $query) => $query->whereHas(
                        'classes',
                        fn(Builder $query) => $query->where(
                            'id',
                            request('class_id')
                        )
                    )
                )
            )
            ->when(
                !is_null(request('up_rating')) && !is_null(request('down_rating')),
                fn(Builder $builder) => $builder->whereBetween(
                    'rating',
                    [
                        request('down_rating'),
                        request('up_rating')
                    ]
                )
            )
            ->when(
                !is_null(request('historical_date_range')),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<=',
                    date(
                        'Y-m-d',
                        strtotime(
                            '-' . request('historical_date_range') . ' day'
                        )
                    ) . ' 23:59:59'
                )
            )
            ->when(
                !is_null(request('current_date_range')),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    date(
                        'Y-m-d',
                        strtotime('-' . request('current_date_range') . ' day')
                    ),
                    date('Y-m-d') . " 23:59:59"
                ])
            )
            ->where('status', ClassCSATForm::ACTIVE)
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function graphSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed
    {
        return $this->searchQuery($relations)->get($columns);
    }

    /**
     * @param $student_id
     * @param $class_date_relation_id
     * Display a listing of the resource.
     * @return mixed
     */
    public function checkIfDuplicate($student_id, $class_date_relation_id): mixed
    {
        return $this->model
            ::query()
            ->where('student_id', $student_id)
            ->where('class_date_relation_id', $class_date_relation_id)
            ->count();

    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchClass(
        array $columns = ['id', 'class_name']
    ): Collection
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return Classes::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'class_name',
                            'LIKE',
                            '%' . '%' . request('search') . '%'
                        );
                })
            )
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return int
     */
    public function searchClassCount(
        array $columns = []
    ): int
    {
        return Classes::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'class_name',
                            'LIKE',
                            '%' . '%' . request('search') . '%'
                        );
                })
            )
            ->count();
    }

}

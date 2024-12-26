<?php

namespace Modules\CourseBatch\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\CourseBatch\Entities\EdmingleBatch;
use Modules\CourseBatch\Repositories\Interfaces\EdmingleBatchRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;

class EdmingleBatchRepository extends BaseRepository implements
    EdmingleBatchRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param EdmingleBatch $model
     */
    public function __construct(EdmingleBatch $model)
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
            ::query()->withTrashed()
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    request('course_id')
                )

            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'batch_id',
                    request('batch_id')
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'edmingle_batch_name',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orwhere(
                            'tutor_name',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orWhereHas('courses', function ($query) {
                            $query->where('course_name', 'like', '%' . request('search') . '%');
                        });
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
     * @param array $relations
     * @return mixed
     */
    public function total_edmingle_batch(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_active_edmingle_batch(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '=', EdmingleBatch::ACTIVE)
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_deactive_edmingle_batch(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '=', EdmingleBatch::DEACTIVE)
            ->count();
    }
}

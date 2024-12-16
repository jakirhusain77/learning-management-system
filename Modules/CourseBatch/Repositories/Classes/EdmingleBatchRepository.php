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
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'batchName',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orwhere(
                            'courseName',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orwhere(
                            'tutorName',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orwhere(
                            'edmingleBatchName',
                            'like',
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
}
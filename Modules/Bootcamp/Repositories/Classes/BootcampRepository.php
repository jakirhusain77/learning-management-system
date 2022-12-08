<?php

namespace Modules\Bootcamp\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Bootcamp\Repositories\Interfaces\BootcampRepositoryInterface;

class BootcampRepository extends BaseRepository implements
    BootcampRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Bootcamp $model
     */
    public function __construct(Bootcamp $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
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
            ->whereHas('books')
            ->when(
                !is_null(request('bootcamp_id')),
                fn(Builder $builder) => $builder->where(
                    'id',
                    '=',
                    request('bootcamp_id')
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere('name', 'LIKE', '%' . request('search') . '%')
                    ->orWhereRelation(
                        'books',
                        'name',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
                    ->orWhereRelation(
                        'books',
                        'sku',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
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
}

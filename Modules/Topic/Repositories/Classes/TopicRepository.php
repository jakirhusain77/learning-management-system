<?php

namespace Modules\Topic\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Topic\Entities\Topic;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;

class TopicRepository extends BaseRepository implements TopicRepositoryInterface
{
    /**
     * TopicRepository constructor.
     *
     * @param Topic $model
     */
    public function __construct(Topic $model)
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

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder->where(
                    'title',
                    'LIKE',
                    '%' . request('search') . '%'
                )
            )
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchTopics(array $columns = ['id', 'title']): Collection
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere('title', 'LIKE', '%' . request('search') . '%')
            )
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchTopicsCount(array $columns = []): int
    {
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere('title', 'LIKE', '%' . '%' . request('search') . '%')
            )
            ->count();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchTopicsWithArray(
        array $columns = ['id', 'title']
    ): Collection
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
     * @param array $relations
     * @return mixed
     */
    public function total_topic(array $relations = []): mixed
    {
        return $this->model
            ->query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder->where(
                    'title',
                    'LIKE',
                    '%' . request('search') . '%'
                )
            )
            ->with($relations)
            ->count();
    }
}

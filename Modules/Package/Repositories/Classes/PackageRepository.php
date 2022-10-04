<?php

namespace Modules\Package\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Package\Entities\Package;
use Modules\Package\Repositories\Interfaces\PackageRepositoryInterface;

class PackageRepository extends BaseRepository implements
    PackageRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Package $model
     */
    public function __construct(Package $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param array $withCount
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        array $withCount = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQuery($relations, $withCount)->cursorPaginate(
            $count,
            $columns
        );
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

    private function searchQuery($relations, $withCount = [])
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', '=', request('search'))
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with($relations)
            ->withCount($withCount)
            ->latest('id');
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchPackages(array $columns = ['id', 'name']): Collection
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function searchPackagesCount(array $relations = []): mixed
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->count();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchPackagesWithArray(
        array $columns = ['id', 'name']
    ): Collection {
        return $this->model
            ::query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder->whereIn(
                    'id',
                    request('search')
                )
            )
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchPackagesWithCourses(
        array $columns = ['id', 'name']
    ): Collection {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->whereHas('courses')
            ->limit(10)
            ->get($columns);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_package(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }
}

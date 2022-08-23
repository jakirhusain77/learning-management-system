<?php

namespace Modules\Role\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Role\Entities\Role;
use Modules\Role\Repositories\Interfaces\RoleRepositoryInterface;

class RoleRepository extends BaseRepository implements RoleRepositoryInterface
{
    /**
     * RoleRepository constructor.
     *
     * @param Role $model
     */
    public function __construct(Role $model)
    {
        parent::__construct($model);
    }

    public function findByName($name)
    {
        return $this->model
            ::query()
            ->where('name', $name)
            ->first();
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
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchRoles(array $columns = ['id', 'name']): Collection
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('status', '=', 1)
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->limit(10)
            ->get($columns);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function activeRole(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', 1)
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function deactiveRole(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', 0)
            ->count();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchRolesWithArray(
        array $columns = ['id', 'name']
    ): Collection {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->whereIn(
                    'name',
                    request('search')
                )
            )
            ->get($columns);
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

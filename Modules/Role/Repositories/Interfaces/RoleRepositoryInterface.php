<?php

namespace Modules\Role\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface RoleRepositoryInterface
{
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
    ): CursorPaginator;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchRoles(array $columns = ['id', 'name']): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function activeRole(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function deactiveRole(array $relations = []): mixed;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchRolesWithArray(
        array $columns = ['id', 'name']
    ): Collection;

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int;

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
    ): int;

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
    ): int;
}

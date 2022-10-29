<?php

namespace Modules\User\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserRepositoryInterface
{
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
    ): CursorPaginator;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchRoles(array $columns = ['id', 'name']): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed;

    /**
     * @param $id
     * @return int|bool
     */
    public function changeStatusDisabled($id): int|bool;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchUsers(
        array $columns = ['id', 'first_name', 'last_name', 'status']
    ): Collection;

    /**
     * @param array $columns
     * @return int
     */
    public function searchUsersCount(array $columns = []): int;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchUsersWithArray(
        array $columns = ['id', 'first_name', 'last_name']
    ): Collection;

    /**
     * @param array $array
     * @param array $columns
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function allUsersWithAnArray(
        array $array,
        array $columns
    ): \Illuminate\Database\Eloquent\Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function totalUser(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function activeUser(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function deactiveUser(array $relations = []): mixed;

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

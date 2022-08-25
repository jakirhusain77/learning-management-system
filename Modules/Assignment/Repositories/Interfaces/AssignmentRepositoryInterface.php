<?php

namespace Modules\Assignment\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Pagination\LengthAwarePaginator;

interface AssignmentRepositoryInterface
{
    /**
     * @param array $columns
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        int $count = 15
    ): CursorPaginator;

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
        int   $id,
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
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed;

    /**
     * @param array $ids
     * @return int
     */
    public function deactivateMultiple(array $ids): int;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_assignment(array $relations = []): mixed;

}

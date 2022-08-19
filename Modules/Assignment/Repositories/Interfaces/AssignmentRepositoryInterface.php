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

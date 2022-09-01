<?php

namespace Modules\StudentResults\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StudentResultsRepositoryInterface
{
    /**
     * @param $enrollment_id
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator;

    /**
     * @param $enrollment_id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param $enrollment_id
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        $enrollment_id,
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param $enrollment_id
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        $enrollment_id,
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int;


}

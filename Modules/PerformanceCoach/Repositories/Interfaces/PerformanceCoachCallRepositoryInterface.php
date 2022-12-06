<?php

namespace Modules\PerformanceCoach\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;

interface PerformanceCoachCallRepositoryInterface
{
    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearchForDetails(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator;
}

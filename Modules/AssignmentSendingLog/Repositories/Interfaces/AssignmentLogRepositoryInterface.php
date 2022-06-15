<?php

namespace Modules\AssignmentSendingLog\Repositories\Interfaces;

use Illuminate\Pagination\LengthAwarePaginator;

interface AssignmentLogRepositoryInterface
{
    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_record(array $relations = []): mixed;

    

}

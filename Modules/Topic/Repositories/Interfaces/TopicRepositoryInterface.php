<?php

namespace Modules\Topic\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TopicRepositoryInterface
{
    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;
}

<?php

namespace Modules\NPS\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface NPSFormRepositoryInterface
{
    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function getList(
        array $columns = ['*'],
        array $relations = [],
        int $count = 3
    ): LengthAwarePaginator;
}

<?php

namespace Modules\ClassCSAT\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ClassCSATFormRepositoryInterface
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
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function graphSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

}

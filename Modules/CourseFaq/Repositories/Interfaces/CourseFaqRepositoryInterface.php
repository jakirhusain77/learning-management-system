<?php

namespace Modules\CourseFaq\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CourseFaqRepositoryInterface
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

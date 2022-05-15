<?php

namespace Modules\StudentResults\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StudentResultsRepositoryInterface
{
    /**
     * @param $senrollment_id
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;


}

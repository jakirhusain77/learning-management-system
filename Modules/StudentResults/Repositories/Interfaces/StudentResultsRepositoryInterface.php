<?php

namespace Modules\StudentResults\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StudentResultsRepositoryInterface
{
    /**
     * @param $student_id
     * @param $course_id
     * @param $batch_id
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        $student_id,
        $course_id,
        $batch_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;


}

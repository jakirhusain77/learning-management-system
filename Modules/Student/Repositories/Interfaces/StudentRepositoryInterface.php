<?php

namespace Modules\Student\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StudentRepositoryInterface
{
    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @param $data
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        $data,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;

    /**
     * @param array $columns
     * @param array $relations
     * @param $data
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        $data,
        array $columns = ['*'],
        array $relations = []
    ): Collection;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudentsWithCustomResponse(
        array $columns = ['id', 'name', 'reg_code']
    ): Collection;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudents(
        array $columns = ['id', 'full_name']
    ): Collection;
}

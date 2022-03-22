<?php

namespace Modules\Enrollment\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface EnrollmentRepositoryInterface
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
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection;

    /**
     * @return int
     */
    public function total(): int;

    /**
     * @return int
     */
    public function active(): int;

    /**
     * @return int
     */
    public function deactive(): int;

    /**
     * @param array $ids
     * @return int
     */
    public function activate(array $ids): int;

    public function findByEnrollmentCode($enrollment_code);
}

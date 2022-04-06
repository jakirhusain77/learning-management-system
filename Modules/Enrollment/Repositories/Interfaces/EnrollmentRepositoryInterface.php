<?php

namespace Modules\Enrollment\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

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

    /**
     * @param int $id
     * @param array $attributes
     * @return int
     */
    public function updateCertifiedStatus(int $id, array $attributes): int;

    /**
     * @param $enrollment_code
     * @return Model|null
     */
    public function findByEnrollmentCode($enrollment_code): ?Model;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchEnrollments(
        array $columns = ['id', 'enrollment_code']
    ): Collection;

    /**
     * @param int $currentId
     * @param int $newId
     * @return int
     */
    public function updateTheCourseIdToNewId(int $currentId, int $newId): int;
}

<?php

namespace Modules\Student\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StudentRepositoryInterface
{
    /**
     * @param $data
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        $data,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param $data
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        $data,
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param $data
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        $data,
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @param $data
     * @return CursorPaginator
     */
    public function allWithSearch(
        $data,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator;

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
     * @param array $relations
     * @param $data
     * @return mixed
     */
    public function allWithSearchTotal($data, array $relations = []): mixed;

    /**
     * @param array $relations
     * @param $data
     * @return mixed
     */
    public function allWithSearchActiveCount(
        $data,
        array $relations = []
    ): mixed;

    /**
     * @param array $relations
     * @param $data
     * @return mixed
     */
    public function allWithSearchDeactiveCount(
        $data,
        array $relations = []
    ): mixed;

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

        /**
     * @param array $columns
     * @return Collection
     */
    public function searchCities(
        array $columns = ['id', 'full_name']
    ): Collection;

     /**
     * @param array $columns
     * @return Collection
     */
    public function searchCitiesCount(array $columns = []): int;
    
    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudentsCount(array $columns = []): int;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudentsWithArray(
        array $columns = ['id', 'full_name']
    ): Collection;

    /**
     * @param array $ids
     * @return int
     */
    public function activate(array $ids): int;

    /**
     * @param array $ids
     * @return int
     */
    public function deactivate(array $ids): int;

    /**
     * @param int $days
     * @return int
     */
    public function totalStudentsForLastSpecificDays(int $days): int;

    /**
     * @return Collection
     */
    public function topStudentsWithAssignmentPending(): Collection;

    /**
     * @return int
     */
    public function totalStudents(): int;
}

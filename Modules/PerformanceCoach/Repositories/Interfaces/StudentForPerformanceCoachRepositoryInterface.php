<?php

namespace Modules\PerformanceCoach\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StudentForPerformanceCoachRepositoryInterface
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
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param array $relations
     * @return int
     */
    public function allWithSearchTotal(array $relations = []): int;

    /**
     * @param int $performanceCoachId
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailsWithOutPaginationCount(
        int $performanceCoachId,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $performanceCoachId
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailsWithOutPaginationCountForPagination(
        int $performanceCoachId,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $performanceCoachId
     * @return int
     */
    public function allWithSearchForDetailsWithOutPaginationCurrentAllocationCount(
        int $performanceCoachId
    ): int;

    /**
     * @param int $performanceCoachId
     * @return int
     */
    public function allWithSearchForDetailsWithOutPaginationPauseAllocationCount(
        int $performanceCoachId
    ): int;

    /**
     * @param int $performanceCoachId
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearchForDetails(
        int $performanceCoachId,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator;

    /**
     * @param int $id
     * @param int $performanceCoachId
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailsCountWithNextPageCursor(
        int $id,
        int $performanceCoachId,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param int $performanceCoachId
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailsCountWithPreviousPageCursor(
        int $id,
        int $performanceCoachId,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $performanceCoachId
     * @param array $relations
     * @return int
     */
    public function allWithSearchForDetailsTotal(
        int $performanceCoachId,
        array $relations = []
    ): int;

    /**
     * @param array $relations
     * @return int
     */
    public function allWithSearchTotalPcAssigned(array $relations = [], int $performanceCoachingTabStatus): int;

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
     * @param array|string[] $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchStudentPauseCount(
        array $columns = ['*'],
        array $relations = [],
        int $performanceCoachingTabStatus
    ): int;

    public function allWithSearchStudentResumeCount(
        array $columns = ['*'],
        array $relations = [],
        int $performanceCoachingTabStatus
    ): int;

    public function allWithSearchRequestStudentPauseCount(
        array $columns = ['*'],
        array $relations = [],
        int $performanceCoachingTabStatus
    ): int;

    /**
     *  Get All student Count
     */
    public function getAllStudentCount(): String;

}

<?php

namespace Modules\CourseBatch\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CourseBatchesRepositoryInterface
{
    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator;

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
     * @param array $columns
     * @return Collection
     */
    public function searchBatches(
        array $columns = ['id', 'batch_date']
    ): Collection;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourseBatchCount(array $columns = []): mixed;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchBatchesWithArray(
        array $columns = ['id', 'batch_date']
    ): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_course_batch(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_active_course_batch(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_deactive_course_batch(array $relations = []): mixed;
}

<?php

namespace Modules\Evaluator\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface EvaluatorRepositoryInterface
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
        int   $count = 15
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
        int   $id,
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
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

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
     * @return Collection
     */
    public function topEvaluatorsWithMostResultsInBacklog(): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_evaluator(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_active_evaluator(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_deactive_evaluator(array $relations = []): mixed;

      /**
     * @param array $relations
     * @return mixed
     */
    public function total_assignments(array $relations = []): mixed;

        /**
     * @param array $relations
     * @return mixed
     */
    public function total_pending_assignments(array $relations = []): mixed;

         /**
     * @param array $relations
     * @return mixed
     */
    public function total_backlog_assignments(array $relations = []): mixed;
    
    
}

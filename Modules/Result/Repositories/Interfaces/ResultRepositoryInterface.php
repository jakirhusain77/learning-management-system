<?php

namespace Modules\Result\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ResultRepositoryInterface
{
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
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int   $count = 15
    ): CursorPaginator;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithTotalSearch(array $relations = []): mixed;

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
     * @param array $columns
     * @param array $relations
     * @param $evaluator_id
     * @return mixed
     */
    public function getEvaluatorPendingAssignment(
        $evaluator_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param array $columns
     * @param array $relations
     * @param $evaluator_id
     * @return mixed
     */
    public function getEvaluatorBacklogAssignment(
        $evaluator_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param array $columns
     * @param array $relations
     * @param $evaluator_id
     * @return mixed
     */
    public function getEvaluatorTotalAssignment(
        $evaluator_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param $formar_evaluator_id
     * @param $new_evaluator_id
     * @return mixed
     */
    public function assignEvaluatorSingle(
        $formar_evaluator_id,
        $new_evaluator_id
    ): mixed;

    /**
     * @return Collection
     */
    public function resultsForZipDownload(): Collection;

    /**
     * @param $assignment_id
     * @param $student_id
     * @return mixed
     */
    public function getStudentAssignmentResubmissionList(
        $assignment_id,
        $student_id
    ): mixed;

    /**
     * @return mixed
     */
    public function getPendinAssignmentcount(): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchSubmittedCount(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchEvaluatedCount(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchBacklogCount(array $relations = []): mixed;

    /**
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function allResultIds(
        array $columns = ['id'],
        array $relations = []
    ): mixed;

    /**
     * @return int
     */
    public function totalResultsWhereStatusIsPending(): int;

    /**
     * @return int
     */
    public function totalResultsWhereStatusIsEvaluated(): int;

    /**
     * @return int
     */
    public function totalResultsWhereStatusIsBacklog(): int;

    /**
     * @return int
     */
    public function totalResults(): int;
}

<?php

namespace Modules\StudentAssignment\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface StudentAssignmentRepositoryInterface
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
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotalCount(array $relations = []): mixed;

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
     * @param $enrollment_id
     * @param $topic_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function checkEnrollmentTopic(
        $enrollment_id,
        $topic_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param array $ids
     * @return int
     */
    public function deleteMultipleWhereStatusIsNotSubmitted(array $ids): int;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchSubmittedCount(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchOnlySubmittedCount(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchCreatedCount(array $relations = []): mixed;

    /**
     * @param int $days
     * @return int
     */
    public function totalStudentAssignmentsForLastSpecificDays(int $days): int;

    /**
     * @param int $days
     * @return int
     */
    public function totalStudentAssignmentsForLastSpecificDaysWhereStatusIsSubmitted(
        int $days
    ): int;

    /**
     * @param int $days
     * @return int
     */
    public function totalStudentAssignmentsForLastSpecificDaysWhereStatusIsEvaluated(
        int $days
    ): int;

    /**
     * @param int $days
     * @return int
     */
    public function totalStudentAssignmentsForLastSpecificDaysWhereStatusIsPending(
        int $days
    ): int;

    /**
     * @return int
     */
    public function totalStudentAssignmentsWhereStatusIsPending(): int;

    /**
     * @return int
     */
    public function totalStudentAssignmentsWhereStatusIsSubmittedAndEvaluated(): int;

    /**
     * @return int
     */
    public function totalStudentAssignmentsWhereStatusIsEvaluated(): int;

    /**
     * @return int
     */
    public function totalStudentAssignments(): int;

    /**
     * @return int
     */
    public function totalStudentAssignmentsWhereStatusIsSubmitted(): int;
}

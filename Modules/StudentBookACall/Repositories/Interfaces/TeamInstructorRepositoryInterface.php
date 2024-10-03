<?php

namespace Modules\StudentBookACall\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TeamInstructorRepositoryInterface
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
     * @param array $relations
     * @return mixed
     */
    public function totalInstructors(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function totalActiveInstructors(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function totalDeactiveInstructors(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return int
     */
    public function todayCalls(array $relations = []): int;

    /**
     * @param array $relations
     * @return int
     */
    public function upcomingMeetingsCallsCount(array $relations = []): int;

     /**
     * @param array $relations
     * @return int
     */
    public function totalCallsCount(array $relations = []): int;


     /**
     * @param array $relations
     * @return int
     */
    public function missedCallsCount(array $relations = []): int;

     /**
     * @param array $relations
     * @return int
     */
    public function cancelledCallsCount(array $relations = []): int;

     /**
     * @param array $relations
     * @return int
     */
    public function passedCallsCount(array $relations = []): int;

}

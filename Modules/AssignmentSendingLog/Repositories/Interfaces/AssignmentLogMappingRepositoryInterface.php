<?php

namespace Modules\AssignmentSendingLog\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AssignmentLogMappingRepositoryInterface
{
     /** 
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @param int $assignment_log_id
     * @return CursorPaginator
     */
    public function getStudentList(
        $assignment_log_id,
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
        $assingment_log_id,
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
        $assingment_log_id,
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
        $assingment_log_id,
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $assignment_log_id
     * @param array $relations
     * @return mixed
     */
    public function getStudentListTotal($assignment_log_id, array $relations = []): mixed;

     /** 
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @param int $assignment_log_id
     * @return mixed
     */
    public function getSuccessfulStudentCount(
        $assignment_log_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /** 
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @param int $assignment_log_id
     * @return mixed
     */
    public function getUnsuccessfulStudentCount(
        $assignment_log_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

}

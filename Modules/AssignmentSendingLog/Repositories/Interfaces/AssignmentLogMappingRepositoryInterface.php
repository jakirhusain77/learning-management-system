<?php

namespace Modules\AssignmentSendingLog\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AssignmentLogMappingRepositoryInterface
{
     /** 
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @param int $assignment_log_id
     * @return LengthAwarePaginator
     */
    public function getStudentList(
        $assignment_log_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;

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

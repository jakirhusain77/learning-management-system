<?php

namespace Modules\ProjectManagement\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface ProjectRepositoryInterface
{
    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithFilters(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;

    /**
     * @param $courseId
     * @param $batchId
     * @return Model|null
     */
    public function projectWithSpecificCourseAndBatch(
        $courseId,
        $batchId
    ): ?Model;

    /**
     * @param $projectName
     * @return mixed
     */
    public function checkDuplicateProjectName(
        $projectName
    ): mixed;

    /**
     * @param $projectId
     * @param $projectName
     * @return mixed
     */
    public function checkDuplicateProjectNameEdit(
        $projectId,
        $projectName
    ): mixed;
}

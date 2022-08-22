<?php

namespace Modules\ProjectManagement\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface ProjectRepositoryInterface
{
    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithFilters(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator;

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithFiltersWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithFiltersCountWithNextPageCursor(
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
    public function allWithFiltersCountWithPreviousPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithFiltersTotal(array $relations = []): mixed;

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
    public function checkDuplicateProjectName($projectName): mixed;

    /**
     * @param $projectId
     * @param $projectName
     * @return mixed
     */
    public function checkDuplicateProjectNameEdit(
        $projectId,
        $projectName
    ): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_project(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_associated_mentor(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_associated_enrollments(array $relations = []): mixed;
}

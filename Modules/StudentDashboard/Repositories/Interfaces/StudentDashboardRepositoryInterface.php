<?php

namespace Modules\StudentDashboard\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface StudentDashboardRepositoryInterface
{
    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getPendingAssignmentLatestFive(
        $student_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getLatestFiveClass(
        $student_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

     /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getCourseAssignmentSubmission(
        $student_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

     /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function getTopperData(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getCoursesListForDropdown(
        $student_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getPackageNameWithCourseCount(
        $student_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

}

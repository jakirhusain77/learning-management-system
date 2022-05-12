<?php

namespace Modules\StudentClasses\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StudentClassesRepositoryInterface
{
    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @param $data
     * @return LengthAwarePaginator
     */
    public function getAllClass(
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @param $student_id
     * @param $course_id
     * @return LengthAwarePaginator
     */
    public function getAllClassByCourse(
        $student_id,
        $course_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;

     /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @param $student_id
     * @param $date
     * @return LengthAwarePaginator
     */
    public function getAllClassByDate(
        $student_id,
        $date,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;

}

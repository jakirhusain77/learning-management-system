<?php

namespace Modules\CourseCompletionMaster\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Pagination\LengthAwarePaginator;

interface CourseCompletionMasterRepositoryInterface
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
        int $count = 15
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
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed;

     /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function allWithoutPaginationWithSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param $bootcamp_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getBootcampWrittenCount(
        $bootcamp_id,
        $enrollment_id,
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): mixed;

    /**
     * @param $enrollment_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getEnrollmentWrittenCount(
        $enrollment_id,
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): mixed;

    /**
     * @param $enrollment_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getEnrollmentSubjectiveCount(
        $enrollment_id,
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): mixed;

     /**
     * @param $enrollment_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getSubjectiveResults(
        array $assignment_ids,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

     /**
     * @param $enrollment_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getWrittenResults(
        array $assignment_ids,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

     /**
     * @param $enrollment_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getBootcampWrittenResults(
        array $assignment_ids,
        array $columns = ['*'],
        array $relations = []
    ): mixed;


    /**
     * @param $course_id
     * @param $batch_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getTotalClassDetails(
        $student_id,
        $course_id,
        $batch_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param $course_id
     * @param $batch_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getAttendedClassDetails(
        $student_id,
        $course_id,
        $batch_id,
        array $relations = []
    ): mixed;

    /**
     * @param $course_id
     * @param $batch_id
     * @param $student_id
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getAbsentClassDetails(
        $student_id,
        $course_id,
        $batch_id,
        array $relations = []
    ): mixed;
    
}

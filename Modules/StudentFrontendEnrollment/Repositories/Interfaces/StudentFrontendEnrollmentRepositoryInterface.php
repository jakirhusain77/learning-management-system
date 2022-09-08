<?php

namespace Modules\StudentFrontendEnrollment\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface StudentFrontendEnrollmentRepositoryInterface
{
    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return LengthAwarePaginator
     */
    public function getAllEnrollments(
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): LengthAwarePaginator;
    
    /**
     * @param $course_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getAllFaqs(
        $course_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed;

    /**
     * @param $course_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getFaqs(
        $course_id,
        $limit,
        $offset,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed;

    /**
     * @param $course_id
     * @return mixed
     */
    public function getFaqsCount(
        $course_id
    ): mixed;

    /**
     * @param $enrollment_id
     * @return mixed
     */
    public function getCourse(
        $enrollment_id
    ): mixed;

    /**
     * @param $enrollment_id
     * @return mixed
     */
    public function getBatch(
        $enrollment_id
    ): mixed;

    /**
     * @param $course_id
     * @param $batch_id
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getResult(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed;

    /**
     * @param $course_id
     * @param $batch_id
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getEnrollmentResult(
        $enrollment_id,
        $limit,
        $offset,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed;

    /**
     * @param $course_id
     * @param $batch_id
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getResultCount(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed;

    /**
     * @param $enrollment_id
     * @return mixed
     */
    public function get_course_related_to_enrollment(
        $enrollment_id,
    ): mixed;

    /**
     * @param $enrollment_id
     * @return mixed
     */
    public function get_batch_related_to_enrollment(
        $enrollment_id,
    ): mixed;

    /**
     * @param $enrolment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getTotalWrittenExercise(
        $enrolment_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

        /**
     * @param $enrolment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getTotalSubjectiveExercise(
        $enrolment_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

        /**
     * @param $enrolment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getSubmittedWrittenExercise(
        $enrolment_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

        /**
     * @param $enrolment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getSubmittedSubjectiveExercise(
        $enrolment_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

}

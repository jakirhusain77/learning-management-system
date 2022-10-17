<?php

namespace Modules\StudentMyCourses\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface StudentMyCoursesRepositoryInterface
{
    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getAllEnrollments(
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed;

    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getStandAloneEnrollmentsCount(
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed;

    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getStandAloneEnrollments(
        $student_id,
        $limit,
        $offset,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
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

    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getAllPackageEnrollments(
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed;

    /**
     * @param $student_id
     * @param $$course_id
     * @param $package_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getSprcificPackageEnrollments(
        $student_id,
        $package_id,
        $course_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param $student_id
     * @param $package_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getPackageCourseMapping(
        $package_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param $enrollment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getAllAsignments(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed;

    /**
     * @param $enrollment_id
     * @param $limit
     * @param $offset
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function get_assignment_related_to_enrollment(
        $enrollment_id,
        $limit,
        $offset,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): mixed;

    /**
     * @param $enrollment_id
     * @return mixed
     */
    public function get_course_related_to_enrollment($enrollment_id): mixed;

    /**
     * @param $enrollment_id
     * @return mixed
     */
    public function get_batch_related_to_enrollment($enrollment_id): mixed;

    /**
     * @param $enrollment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function get_assignment_related_to_enrollment_count(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed;

    /**
     * @param $student_id
     * @param $assignment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getResultPreview(
        $student_id,
        $assignment_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed;
}

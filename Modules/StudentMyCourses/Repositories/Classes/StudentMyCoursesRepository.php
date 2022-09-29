<?php

namespace Modules\StudentMyCourses\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Modules\Assignment\Entities\Assignment;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\PackageCourseMapping;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentMyCourses\Repositories\Interfaces\StudentMyCoursesRepositoryInterface;

class StudentMyCoursesRepository extends BaseRepository implements
    StudentMyCoursesRepositoryInterface
{
    private StudentAssignment $studentAssignmentModel;
    private Enrollment $enrollmentModel;
    private Course $courseModel;
    private Student $studentModel;
    private Classes $classModel;
    private Result $resultModel;
    private ClassOccurranceDate $ClassOccurranceDateModel;

    private PackageCourseMapping $packageCourseMappingModel;

    public function __construct(
        StudentAssignment    $studentAssignmentModel,
        Enrollment           $enrollmentModel,
        Student              $studentModel,
        Course               $courseModel,
        Classes              $classModel,
        Result               $resultModel,
        PackageCourseMapping $packageCourseMappingModel,
        ClassOccurranceDate  $ClassOccurranceDateModel
    )
    {
        $this->studentAssignmentModel = $studentAssignmentModel;
        $this->enrollmentModel = $enrollmentModel;
        $this->studentModel = $studentModel;
        $this->classModel = $classModel;
        $this->courseModel = $courseModel;
        $this->resultModel = $resultModel;
        $this->ClassOccurranceDateModel = $ClassOccurranceDateModel;
        $this->packageCourseMappingModel = $packageCourseMappingModel;
    }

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
    ): mixed
    {
        return $this->resultModel::query()
            ->where('student_id', $student_id)
            ->where('assignment_id', $assignment_id)
            ->latest()
            ->first();
    }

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
    ): mixed
    {
        return $this->enrollmentModel::query()
            ->where('student_id', $student_id)
            ->where('status', Enrollment::ACTIVE)
            ->where('package_id', null)
            ->latest()
            ->get();
    }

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
    ): mixed
    {
        return $this->enrollmentModel::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'enrollment_code',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'course',
                            'course_name',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'batch',
                            'batch_date',
                            'like',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->where('student_id', $student_id)
            ->where('status', Enrollment::ACTIVE)
            ->whereNull('package_id')
            ->whereNull('bootcamp_id')
            ->whereNull('bootcamp_name')
            ->offset($offset)
            ->limit($limit)
            ->latest()
            ->get();
    }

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
    ): mixed
    {
        return $this->enrollmentModel::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'enrollment_code',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'course',
                            'course_name',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'batch',
                            'batch_date',
                            'like',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->where('student_id', $student_id)
            ->where('status', Enrollment::ACTIVE)
            ->whereNull('package_id')
            ->whereNull('bootcamp_id')
            ->whereNull('bootcamp_name')
            ->count();
    }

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
    ): mixed
    {
        return $this->studentAssignmentModel::query()
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where(
                    'id',
                    $enrollment_id
                )
            )
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where('status', Enrollment::ACTIVE)
            )
            ->where('submit_counter', '<=', StudentAssignment::RESUBMIT_COUNTER)
            ->where('created_at', '<=', date('Y-m-d H:i:s'))
            ->where('status', "!=", StudentAssignment::STATUS_DEACTIVE)
            ->orderBy('submission_last_date', 'ASC')
            ->get();
    }

    /**
     * @param $enrollment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function get_assignment_related_to_enrollment(
        $enrollment_id,
        $limit,
        $offset,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed
    {
        $status = request('status') ?? null;
        if ($status != null) {
            if (in_array("submitted", $status) && in_array("pending", $status)) {
                $status = [3, 1];
            }
            if (in_array("pending", $status)) {
                $status = [1];
            }
            if (in_array("submitted", $status)) {
                $status = [3];
            }
        }
        return $this->studentAssignmentModel::query()
            ->when(
                !is_null($status),
                fn(Builder $builder) => $builder->whereIn('status', $status)
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(
                    function ($query) {
                        $query
                            ->whereRelation(
                                'enrollment',
                                'enrollment_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->orWhereRelation(
                                'assignment',
                                'assignment_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->orWhereRelation('enrollment', function ($query) {
                                $query->whereRelation(
                                    'course',
                                    'course_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                );
                            })
                            ->orWhereRelation('assignment', function ($query) {
                                $query->whereRelation(
                                    'topic',
                                    'title',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                );
                            });
                    }
                )
            )
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where(
                    'id',
                    $enrollment_id
                )
            )
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where('status', Enrollment::ACTIVE)
            )
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where(
                    'student_id',
                    auth('student')->user()->id
                )
            )
            ->where('submit_counter', '<=', StudentAssignment::RESUBMIT_COUNTER)
            ->where('created_at', '<=', date('Y-m-d H:i:s'))
            ->where('status', "!=", StudentAssignment::STATUS_DEACTIVE)
            ->orderBy('submission_last_date', 'ASC')
            ->offset($offset)
            ->limit($limit)->with($relations)
            ->get();
    }

    /**
     * @param $enrollment_id
     * @return mixed
     */
    public function get_course_related_to_enrollment(
        $enrollment_id
    ): mixed
    {
        return Course::query()
            ->whereRelation(
                'enrollments',
                fn(Builder $builder) => $builder->where(
                    'id',
                    $enrollment_id
                )
            )
            ->whereRelation(
                'enrollments',
                fn(Builder $builder) => $builder->where('status', Enrollment::ACTIVE)
            )
            ->first();
    }

    /**
     * @param $enrollment_id
     * @return mixed
     */
    public function get_batch_related_to_enrollment(
        $enrollment_id,
    ): mixed
    {
        return CourseBatch::query()
            ->whereRelation(
                'enrollments',
                fn(Builder $builder) => $builder->where(
                    'id',
                    $enrollment_id
                )
            )
            ->whereRelation(
                'enrollments',
                fn(Builder $builder) => $builder->where('status', Enrollment::ACTIVE)
            )
            ->first();
    }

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
    ): mixed
    {
        return $this->studentAssignmentModel::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(
                    function ($query) {
                        $query
                            ->whereRelation(
                                'enrollment',
                                'enrollment_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->orWhereRelation(
                                'assignment',
                                'assignment_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->orWhereRelation('enrollment', function ($query) {
                                $query->whereRelation(
                                    'course',
                                    'course_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                );
                            })
                            ->orWhereRelation('assignment', function ($query) {
                                $query->whereRelation(
                                    'topic',
                                    'title',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                );
                            });
                    }
                )
            )
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where(
                    'id',
                    $enrollment_id
                )
            )
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where('status', Enrollment::ACTIVE)
            )
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where(
                    'student_id',
                    auth('student')->user()->id
                )
            )
            ->where('submit_counter', '<=', StudentAssignment::RESUBMIT_COUNTER)
            ->where('created_at', '<=', date('Y-m-d H:i:s'))
            ->where('status', "!=", StudentAssignment::STATUS_DEACTIVE)
            ->orderBy('submission_last_date', 'ASC')
            ->count();
    }

    /**
     * @param $student_id
     * @param $package_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getAllPackageEnrollments(
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): mixed
    {
        return $this->enrollmentModel::query()
            ->where('student_id', $student_id)
            ->where('status', Enrollment::ACTIVE)
            ->where('package_id', '!=', null)
            ->groupBy('package_id')
            ->latest()
            ->get();
    }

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
        array $relations = [],
    ): mixed
    {
        return $this->packageCourseMappingModel::query()
            ->where('package_id', $package_id)
            ->latest()
            ->get();
    }


    /**
     * @param $student_id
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
        array $relations = [],
    ): mixed
    {
        return $this->enrollmentModel::query()
            ->where('student_id', $student_id)
            ->where('package_id', $package_id)
            ->where('course_id', $course_id)
            ->where('status', Enrollment::ACTIVE)
            ->latest()
            ->get();
    }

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
    ): mixed
    {
        return $this->studentAssignmentModel::query()
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where(
                    'id',
                    $enrolment_id
                )
            )
            ->whereRelation(
                'assignment',
                fn(Builder $builder) => $builder->where(
                    'assignment_type',
                    Assignment::TYPE_WRITTEN
                )
            )
            ->sum('number_of_exercises');
    }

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
    ): mixed
    {
        return $this->studentAssignmentModel::query()
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where(
                    'id',
                    $enrolment_id
                )
            )
            ->whereRelation(
                'assignment',
                fn(Builder $builder) => $builder->where(
                    'assignment_type',
                    Assignment::TYPE_SUBJECTIVE
                )
            )
            ->sum('number_of_exercises');
    }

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
    ): mixed
    {
        return $this->studentAssignmentModel::query()
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where(
                    'id',
                    $enrolment_id
                )
            )
            ->where('status', StudentAssignment::STATUS_SUBMITTED)
            ->whereRelation(
                'assignment',
                fn(Builder $builder) => $builder->where(
                    'assignment_type',
                    Assignment::TYPE_WRITTEN
                )
            )
            ->sum('number_of_exercises');
    }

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
    ): mixed
    {
        return $this->studentAssignmentModel::query()
            ->whereRelation(
                'enrollment',
                fn(Builder $builder) => $builder->where(
                    'id',
                    $enrolment_id
                )
            )
            ->where('status', StudentAssignment::STATUS_SUBMITTED)
            ->whereRelation(
                'assignment',
                fn(Builder $builder) => $builder->where(
                    'assignment_type',
                    Assignment::TYPE_SUBJECTIVE
                )
            )
            ->sum('number_of_exercises');
    }
}

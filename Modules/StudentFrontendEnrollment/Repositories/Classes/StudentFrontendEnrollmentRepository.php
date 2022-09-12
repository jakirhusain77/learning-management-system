<?php

namespace Modules\StudentFrontendEnrollment\Repositories\Classes;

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
use Modules\CourseFaq\Entities\CourseFaq;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentFrontendEnrollment\Repositories\Interfaces\StudentFrontendEnrollmentRepositoryInterface;

class StudentFrontendEnrollmentRepository extends BaseRepository implements
StudentFrontendEnrollmentRepositoryInterface
{
    private StudentAssignment $studentAssignmentModel;
    private Enrollment $enrollmentModel;
    private Course $courseModel;
    private Student $studentModel;
    private Classes $classModel;
    private ClassOccurranceDate $ClassOccurranceDateModel;
    private CourseFaq $courseFaq;
    private Result $ResultModel;

    public function __construct(
        StudentAssignment $studentAssignmentModel,
        Enrollment $enrollmentModel,
        Student $studentModel,
        Course $courseModel,
        Classes $classModel,
        ClassOccurranceDate $ClassOccurranceDateModel,
        CourseFaq $courseFaq,
        Result $ResultModel
    ) {
        $this->studentAssignmentModel = $studentAssignmentModel;
        $this->enrollmentModel = $enrollmentModel;
        $this->studentModel = $studentModel;
        $this->classModel = $classModel;
        $this->courseModel = $courseModel;
        $this->ClassOccurranceDateModel = $ClassOccurranceDateModel;
        $this->courseFaq = $courseFaq;
        $this->ResultModel = $ResultModel;
    }

  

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
    ): LengthAwarePaginator{
        return $this->enrollmentModel::query()
                ->where('student_id',$student_id)
                ->where('status',Enrollment::ACTIVE)
                ->where('package_id',null)
                ->latest()
                ->paginate($count,$columns);
    }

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
    ): mixed{
        return $this->courseFaq::query()
                ->where('course_id',$course_id)
                ->get();
    }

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
    ): mixed{
        return $this->courseFaq::query()
                ->where('course_id',$course_id)
                ->get();
    }

    /**
     * @param $course_id
     * @return mixed
     */
    public function getFaqsCount(
        $course_id
    ): mixed{
        return $this->courseFaq::query()
                ->where('course_id',$course_id)
                ->count();
    }

    /**
     * @param $course_id
     * @return mixed
     */
    public function getCourse(
        $enrollment_id
    ): mixed{
        return Course::query()
            ->whereRelation(
                'enrollments',
                fn (Builder $builder) => $builder->where(
                    'id',
                    $enrollment_id
                )
            )
            ->whereRelation(
                'enrollments',
                fn (Builder $builder) => $builder->where('status', Enrollment::ACTIVE)
            )
            ->first();
    }

    /**
     * @param $course_id
     * @return mixed
     */
    public function getBatch(
        $enrollment_id
    ): mixed{
        return CourseBatch::query()
            ->whereRelation(
                'enrollments',
                fn (Builder $builder) => $builder->where(
                    'id',
                    $enrollment_id
                )
            )
            ->whereRelation(
                'enrollments',
                fn (Builder $builder) => $builder->where('status', Enrollment::ACTIVE)
            )
            ->first();
    }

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
    ): mixed{
        return $this->ResultModel::query()
                ->whereRelation(
                    'student_assignment',
                    fn(Builder $builder) => $builder->whereRelation(
                        'enrollment',
                        fn(Builder $builder) => $builder
                        ->where(
                            'id',
                            $enrollment_id
                        )
                    )
                )
                ->where('status', Result::EVALUATED)
                ->get();
    }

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
    ): mixed{
        return $this->ResultModel::query()
                ->whereRelation(
                    'student_assignment',
                    fn(Builder $builder) => $builder->whereRelation(
                        'enrollment',
                        fn(Builder $builder) => $builder
                        ->where(
                            'id',
                            $enrollment_id
                        )
                    )
                )
                ->where('status', Result::EVALUATED)
                ->offset($offset)
                ->limit($limit)
                ->get();
    }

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
    ): mixed{
        return $this->ResultModel::query()
                ->whereRelation(
                    'student_assignment',
                    fn(Builder $builder) => $builder->whereRelation(
                        'enrollment',
                        fn(Builder $builder) => $builder
                        ->where(
                            'id',
                            $enrollment_id
                        )
                    )
                )
                ->where('status', Result::EVALUATED)
                ->count();
    }

    /**
     * @param $enrollment_id
     * @return mixed
     */
    public function get_course_related_to_enrollment(
        $enrollment_id
    ): mixed {
        return Course::query()
            ->whereRelation(
                'enrollments',
                fn (Builder $builder) => $builder->where(
                    'id',
                    $enrollment_id
                )
            )
            ->whereRelation(
                'enrollments',
                fn (Builder $builder) => $builder->where('status', Enrollment::ACTIVE)
            )
            ->first();
    }

    /**
     * @param $enrollment_id
     * @return mixed
     */
    public function get_batch_related_to_enrollment(
        $enrollment_id,
    ): mixed {
        return CourseBatch::query()
            ->whereRelation(
                'enrollments',
                fn (Builder $builder) => $builder->where(
                    'id',
                    $enrollment_id
                )
            )
            ->whereRelation(
                'enrollments',
                fn (Builder $builder) => $builder->where('status', Enrollment::ACTIVE)
            )
            ->first();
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
    ): mixed{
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
    ): mixed{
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
    ): mixed{
        return $this->studentAssignmentModel::query()
                    ->whereRelation(
                        'enrollment',
                            fn(Builder $builder) => $builder->where(
                                'id',
                                $enrolment_id
                        )
                    )
                    ->where('status',StudentAssignment::STATUS_SUBMITTED)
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
    ): mixed{
        return $this->studentAssignmentModel::query()
                    ->whereRelation(
                        'enrollment',
                            fn(Builder $builder) => $builder->where(
                                'id',
                                $enrolment_id
                        )
                    )
                    ->where('status',StudentAssignment::STATUS_SUBMITTED)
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

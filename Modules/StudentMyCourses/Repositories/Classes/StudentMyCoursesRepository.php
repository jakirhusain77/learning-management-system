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
use Modules\Enrollment\Entities\Enrollment;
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

    public function __construct(
        StudentAssignment $studentAssignmentModel,
        Enrollment $enrollmentModel,
        Student $studentModel,
        Course $courseModel,
        Classes $classModel,
        Result $resultModel,
        ClassOccurranceDate $ClassOccurranceDateModel
    ) {
        $this->studentAssignmentModel = $studentAssignmentModel;
        $this->enrollmentModel = $enrollmentModel;
        $this->studentModel = $studentModel;
        $this->classModel = $classModel;
        $this->courseModel = $courseModel;
        $this->resultModel = $resultModel;
        $this->ClassOccurranceDateModel = $ClassOccurranceDateModel;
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
    ): mixed{
       return $this->resultModel::query()
                ->where('student_id',$student_id)
                ->where('assignment_id',$assignment_id)
                ->get();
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
     * @param $enrollment_id
     * @param array $columns
     * @param array $relations
     * @return LengthAwarePaginator
     */
    public function getAllAsignments(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): LengthAwarePaginator{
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
                            fn(Builder $builder) => $builder->where('status',Enrollment::ACTIVE)
                    )
                    ->paginate($count,$columns);
    }

    /**
     * @param $student_id
     * @param $package_id
     * @param array $columns
     * @param array $relations
     * @return LengthAwarePaginator
     */
    public function getAllPackageEnrollments(
        $student_id,
        $package_id,
        array $columns = ['*'],
        array $relations = [],
        $count = 15
    ): LengthAwarePaginator{
        return $this->enrollmentModel::query()
                ->where('student_id',$student_id)
                ->where('status',Enrollment::ACTIVE)
                ->where('package_id',$package_id)
                ->latest()
                ->paginate($count,$columns);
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

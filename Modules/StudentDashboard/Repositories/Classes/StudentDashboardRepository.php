<?php

namespace Modules\StudentDashboard\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentDashboard\Repositories\Interfaces\StudentDashboardRepositoryInterface;

class StudentDashboardRepository extends BaseRepository implements
    StudentDashboardRepositoryInterface
{
    private StudentAssignment $studentAssignmentModel;
    private Enrollment $enrollmentModel;
    private Course $courseModel;
    private Student $studentModel;
    private Classes $classModel;
    private ClassOccurranceDate $ClassOccurranceDateModel;

    public function __construct(
        StudentAssignment $studentAssignmentModel,
        Enrollment $enrollmentModel,
        Student $studentModel,
        Course $courseModel,
        Classes $classModel,
        ClassOccurranceDate $ClassOccurranceDateModel
    ) {
        $this->studentAssignmentModel = $studentAssignmentModel;
        $this->enrollmentModel = $enrollmentModel;
        $this->studentModel = $studentModel;
        $this->classModel = $classModel;
        $this->courseModel = $courseModel;
        $this->ClassOccurranceDateModel = $ClassOccurranceDateModel;
    }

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
    ): mixed {
        return $this->studentAssignmentModel::query()
                ->whereHas('enrollment',
                    fn(Builder $builder) => $builder->where(
                        'student_id',
                        $student_id
                    )
                )
                ->where('submission_last_date','>',date('Y-m-d'))
                ->where('status',StudentAssignment::STATUS_PENDING)
                ->limit(5)
                ->get();
    }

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
    ): mixed{
        return $this->ClassOccurranceDateModel::query()
            ->whereRelation(
                    'classParticipants',
                        fn(Builder $builder) => $builder->where(
                            'student_id',
                            $student_id
                    )
                )
            ->where('class_start','>=',date('Y-m-d H:i:s'))
            ->limit(3)
            ->orderBy('id')
            ->get();
    }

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
    ): mixed{
        return $this->enrollmentModel::query()
                ->where('student_id',$student_id)
                ->where('status',Enrollment::ACTIVE)
                ->where('package_id',null)
                ->get();
    }

     /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function getTopperData(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->model
            ::query()
            ->where('id', auth('student')->user()->id)
            ->get();
    }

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
    ): mixed{
        return $this->courseModel::query()
            ->whereRelation(
                'enrollments',
                    fn(Builder $builder) => $builder->where(
                        'student_id',
                        $student_id
                )
            )
            ->get(['id','course_name']);
    }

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
    ): mixed{
        return $this->enrollmentModel::query()
                ->where('student_id',$student_id)
                ->where('status',Enrollment::ACTIVE)
                ->where('package_id','!=',null)
                ->get();
    }
}

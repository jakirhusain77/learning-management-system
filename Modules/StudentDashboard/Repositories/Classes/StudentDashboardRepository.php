<?php

namespace Modules\StudentDashboard\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use DB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;
use Modules\Result\Entities\Result;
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
        return $this->studentAssignmentModel
            ::query()
            ->whereHas(
                'enrollment',
                fn (Builder $builder) => $builder->where(
                    'student_id',
                    $student_id
                )
            )
            ->where('submission_last_date', '>', date('Y-m-d'))
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->where('status', StudentAssignment::STATUS_ACTIVE);
                });
                $query->orWhere(function ($query) {
                    $query->where('status', StudentAssignment::STATUS_PENDING);
                });
            })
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
    ): mixed {
        return $this->ClassOccurranceDateModel
            ::query()
            ->whereRelation(
                'classes',
                fn (Builder $builder) => $builder->whereRelation(
                    'classParticipants',
                    fn (Builder $builder) => $builder->where(
                        'student_id',
                        $student_id
                    )
                )
            )
            ->where('class_start', '>=', date('Y-m-d H:i:s'))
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
    ): mixed {
        return $this->enrollmentModel
            ::query()
            ->where('student_id', $student_id)
            ->where('status', Enrollment::ACTIVE)
            ->where('package_id', null)
            ->get();
    }

    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getCourseForClass(
        $student_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->enrollmentModel
            ::query()
            ->where('student_id', $student_id)
            ->where('status', Enrollment::ACTIVE)
            ->get();
    }

    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getTopperData(
        $enrollment_id,
        $course_id,
        $batch_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return Result::query()
            ->whereRelation(
                'student_assignment',
                fn (Builder $builder) => $builder->whereRelation(
                    'enrollment',
                    fn (Builder $builder) => $builder
                        // ->where(
                        //     'id',
                        //     $enrollment_id
                        // )
                        ->where('course_id', $course_id)
                        ->where('batch_id', $batch_id)
                        ->where('bootcamp_id', null)
                )
            )
            ->get();
    }

    /**
     * @param $enrollment_id
     * @param $course_id
     * @param $batch_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getTopperListData(
        $enrollment_id,
        $course_id,
        $batch_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return Result::query()
            ->select(['id', 'student_id'])
            ->whereRelation(
                'student_assignment',
                fn (Builder $builder) => $builder->whereRelation(
                    'enrollment',
                    fn (Builder $builder) => $builder
                        ->where('course_id', $course_id)
                        ->where('batch_id', $batch_id)
                )
            )
            ->whereRelation(
                'student_assignment',
                fn (Builder $builder) => $builder->whereRelation(
                    'assignment',
                    fn (Builder $builder) => $builder
                        ->where('assignment_type', 0)
                )
            )
            ->where('evaluation_date', '!=', null)
            ->with([
                'student' => fn ($builder) => $builder
                    ->select(['id', 'full_name'])
                    ->withCount([
                        'resultExercisesScores as exercise_score_count' => fn (
                            Builder $builder
                        ) => $builder
                            ->whereNotNull('obtain_marks')
                            ->whereRelation(
                                'result',
                                fn ($builder) => $builder->whereRelation(
                                    'student_assignment',
                                    fn (
                                        Builder $builder
                                    ) => $builder->whereRelation(
                                        'enrollment',
                                        fn (Builder $builder) => $builder
                                            ->where('course_id', $course_id)
                                            ->where('batch_id', $batch_id)
                                    )
                                )
                            )
                            ->whereRelation(
                                'result',
                                fn ($builder) => $builder->whereRelation(
                                    'student_assignment',
                                    fn (Builder $builder) => $builder->whereRelation(
                                        'assignment',
                                        fn (Builder $builder) => $builder
                                            ->where('assignment_type', 0)
                                    )
                                )
                            )
                    ])
            ])
            ->get();
    }

    /**
     * @param $student_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function getCurrentStudentData(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        $enroll = Enrollment::find($enrollment_id);
        $results = Enrollment::query()
            ->join('students', 'students.id', 'enrollments.student_id')
            ->join('courses', 'courses.id', 'enrollments.course_id')
            ->join(
                'course_batches',
                'course_batches.id',
                'enrollments.batch_id'
            )
            ->join(
                'student_assignments',
                'enrollments.id',
                'student_assignments.enrollment_id'
            )
            ->join('results', 'results.assignment_id', 'student_assignments.id')
            ->join(
                'result_exercise_scores',
                'result_exercise_scores.result_id',
                'results.id'
            )
            ->select(DB::raw('sum(result_exercise_scores.obtain_marks) as sum'))
            ->groupBy('enrollments.id')
            ->orderBy('sum', 'DESC')
            ->where('enrollments.bootcamp_id', null)
            ->where('enrollments.course_id', $enroll->course_id)
            ->where('enrollments.batch_id', $enroll->batch_id)
            ->where('enrollments.student_id', auth('student')->user()->id)
            ->first();
        return $results;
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
    ): mixed {
        return $this->enrollmentModel
            ::query()
            ->where('student_id', $student_id)
            ->get();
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
    ): mixed {
        return $this->enrollmentModel
            ::query()
            ->where('student_id', $student_id)
            ->where('status', Enrollment::ACTIVE)
            ->where('package_id', '!=', null)
            ->get();
    }
}

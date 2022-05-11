<?php

namespace Modules\StudentDashboard\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentDashboard\Repositories\Interfaces\StudentDashboardRepositoryInterface;

class StudentDashboardRepository extends BaseRepository implements
    StudentDashboardRepositoryInterface
{
    private StudentAssignment $studentAssignmentModel;
    private Enrollment $enrollmentModel;
    private Student $studentModel;

    public function __construct(
        StudentAssignment $studentAssignmentModel,
        Enrollment $enrollmentModel,
        Student $studentModel
    ) {
        $this->studentAssignmentModel = $studentAssignmentModel;
        $this->enrollmentModel = $enrollmentModel;
        $this->studentModel = $studentModel;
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
                ->get()
                ;
    }
}

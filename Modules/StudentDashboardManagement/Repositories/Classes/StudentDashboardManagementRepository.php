<?php

namespace Modules\StudentDashboardManagement\Repositories\Classes;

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
use Modules\Result\Entities\Result;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentDashboard\Repositories\Interfaces\StudentDashboardRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;
use Modules\StudentDashboardManagement\Repositories\Interfaces\StudentDashboardManagementRepositoryInterface;
use Illuminate\Support\Facades\DB;




class StudentDashboardManagementRepository extends BaseRepository implements
    StudentDashboardManagementRepositoryInterface
{
    private StudentAssignment $studentAssignmentModel;
    private Enrollment $enrollmentModel;
    private Course $courseModel;
    private Student $studentModel;
    private Classes $classModel;
    private StudentDashboardJourneyStepsMapping $studentDashboardJourneyStepsMappingModel;

    public function __construct(
        StudentAssignment $studentAssignmentModel,
        Enrollment $enrollmentModel,
        Student $studentModel,
        Course $courseModel,
        Classes $classModel,
        StudentDashboardJourneyStepsMapping $studentDashboardJourneyStepsMappingModel
    ) {
        $this->studentAssignmentModel = $studentAssignmentModel;
        $this->enrollmentModel = $enrollmentModel;
        $this->studentModel = $studentModel;
        $this->classModel = $classModel;
        $this->courseModel = $courseModel;
        $this->studentDashboardJourneyStepsMappingModel = $studentDashboardJourneyStepsMappingModel;
    }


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
     ): CursorPaginator{
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
     }

    /**
     * @param array $relations
     * @return Builder|mixed
     */
    public function searchQuery($relations)
    {
        return $this->studentDashboardJourneyStepsMappingModel
            ->query()
            ->select('sdjsm.id', 'sdjsm.student_id', 'sdjsm.status', 'sdjsm.subject_type', 'sdjsm.subject_id', 'sdjsm.step_id')
            ->from('student_dashboard_journey_steps_mapping AS sdjsm')
            ->join(DB::raw('(SELECT MAX(step_id) AS max_step_id, student_id, subject_type, subject_id 
                            FROM student_dashboard_journey_steps_mapping 
                            WHERE status = 1
                            GROUP BY student_id, subject_type, subject_id) AS max_steps'), function($join) {
                $join->on('sdjsm.student_id', '=', 'max_steps.student_id')
                    ->on('sdjsm.subject_type', '=', 'max_steps.subject_type')
                    ->on('sdjsm.subject_id', '=', 'max_steps.subject_id')
                    ->on('sdjsm.step_id', '=', 'max_steps.max_step_id');
            })
            ->searchandFilter(request()->all())
            ->with($relations)
            ->latest('sdjsm.id');
    }

    // public function searchQuery($relations)
    // {
    //     return $this->studentDashboardJourneyStepsMappingModel
    //         ->query()
    //         ->select('sdjsm.id', 'sdjsm.student_id', 'sdjsm.status', 'sdjsm.subject_type', 'sdjsm.subject_id', 'sdjsm.step_id')
    //         ->from('student_dashboard_journey_steps_mapping AS sdjsm')
    //         ->leftJoin(DB::raw('(SELECT MAX(step_id) AS max_step_id, student_id, subject_type, subject_id 
    //                         FROM student_dashboard_journey_steps_mapping 
    //                         WHERE status = 1
    //                         GROUP BY student_id, subject_type, subject_id) AS max_steps'), function($join) {
    //             $join->on('sdjsm.student_id', '=', 'max_steps.student_id')
    //                 ->on('sdjsm.subject_type', '=', 'max_steps.subject_type')
    //                 ->on('sdjsm.subject_id', '=', 'max_steps.subject_id');
    //         })
    //         ->where(function ($query) {
    //             $query->where('sdjsm.status', '=', 1)
    //                 ->orWhereNull('max_steps.student_id');
    //         })
    //         ->where(function ($query) {
    //             $query->where('sdjsm.status', '=', 1)
    //                 ->orWhere(function ($subQuery) {
    //                     $subQuery->where('sdjsm.status', '=', 0)
    //                             ->where('sdjsm.step_id', function ($innerQuery) {
    //                                 $innerQuery->selectRaw('COALESCE(
    //                                             CASE 
    //                                                 WHEN MAX(status) = 0 THEN MIN(step_id) 
    //                                                 ELSE MAX(step_id) 
    //                                             END, 0)')
    //                                             ->from('student_dashboard_journey_steps_mapping')
    //                                             ->whereRaw('student_id = sdjsm.student_id')
    //                                             ->whereRaw('subject_type = sdjsm.subject_type')
    //                                             ->whereRaw('subject_id = sdjsm.subject_id');
    //                             });
    //                 });
    //         })
    //         ->searchandFilter(request()->all())
    //         ->with($relations)
    //         ->latest('sdjsm.id');
    // }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSerchTotal(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

       /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)->count($columns);
    }


        /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('id', '>=', $id)
            ->count($columns);
    }

     /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }


}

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
        ->selectRaw('MAX(id) as id, student_id, status, subject_type, subject_id, step_id, enrollment_id')
        ->groupBy('student_id', 'subject_type', 'subject_id')
        // ->distinct('student_id')
        ->searchandFilter(request()->all())
        ->with($relations)
        ->latest('id');
    }
    /**
     * @param array $relations
     * @return mixed
     */
    // public function allWithSerchTotal(array $relations = []): mixed
    // {
    //      return $this->searchQuery($relations)->count();
    // }

    public function allWithSerchTotal(array $relations = []): int
    {
        return DB::table(DB::raw("({$this->searchQuery($relations)->toSql()}) as grouped"))
            ->mergeBindings($this->searchQuery($relations)->getQuery())
            ->count();
    }

    // public function allWithSerchTotal(array $relations = []): mixed
    // {
    //     // Clone the query and remove groupBy for counting
    //     $query = $this->searchQuery($relations);
    //     return $query->getQuery()->getCountForPagination(); // Avoids the groupBy in count
    // }

       /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    // public function allWithSearchWithOutPaginationCount(
    //     array $columns = ['*'],
    //     array $relations = []
    // ): int {
    //     return $this->searchQuery($relations)->count($columns);
    // }

    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)->get()->count();
    }


        /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    // public function allWithSearchCountWithNextPageCursor(
    //     int $id,
    //     array $columns = ['*'],
    //     array $relations = []
    // ): int {
    //     return $this->searchQuery($relations)
    //         ->where('id', '>=', $id)
    //         ->count($columns);
    // }

    public function allWithSearchCountWithNextPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->havingRaw('MAX(id) >= ?', [$id]) // Use HAVING for grouped queries
            ->get()
            ->count();
    }

     /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    // public function allWithSearchCountWithPreviousPageCursor(
    //     int $id,
    //     array $columns = ['*'],
    //     array $relations = []
    // ): int {
    //     return $this->searchQuery($relations)
    //         ->where('id', '<=', $id)
    //         ->count($columns);
    // }

    public function allWithSearchCountWithPreviousPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->havingRaw('MAX(id) <= ?', [$id]) // Use HAVING for grouped queries
            ->get()
            ->count();
    }


}

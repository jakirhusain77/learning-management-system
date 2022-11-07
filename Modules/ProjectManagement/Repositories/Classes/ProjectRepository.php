<?php

namespace Modules\ProjectManagement\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Entities\ProjectMentor;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectRepositoryInterface;

class ProjectRepository extends BaseRepository implements
    ProjectRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Project $model
     */
    public function __construct(Project $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithFilters(
        array $columns = ['*'],
        array $relations = [],
        int   $count = 15
    ): CursorPaginator
    {
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithFiltersTotal(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('batch_ids')),
                fn(Builder $builder) => $builder->whereIn(
                    'batch_id',
                    request('batch_ids')
                )
            )
            ->when(
                !is_null(request('course_ids')),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    request('course_ids')
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(
                    'name',
                    'LIKE',
                    '%' . request('search') . '%'
                )
            )
            ->where('status', Project::STATUS_ACTIVE)
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithFiltersWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithFiltersCountWithNextPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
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
    public function allWithFiltersCountWithPreviousPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param $courseId
     * @param $batchId
     * @return Model|null
     */
    public function projectWithSpecificCourseAndBatch(
        $courseId,
        $batchId
    ): ?Model
    {
        return $this->model
            ::query()
            ->where('course_id', $courseId)
            ->where('batch_id', $batchId)
            ->first();
    }

    /**
     * @param $projectName
     * @return mixed
     */
    public function checkDuplicateProjectName($projectName): mixed
    {
        return $this->model
            ::query()
            ->where('name', $projectName)
            ->count();
    }

    /**
     * @param $projectId
     * @param $projectName
     * @return mixed
     */
    public function checkDuplicateProjectNameEdit(
        $projectId,
        $projectName
    ): mixed
    {
        return $this->model
            ::query()
            ->where('name', $projectName)
            ->where('id', '!=', $projectId)
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_project(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_associated_mentor(array $relations = []): mixed
    {
        $projects = $this->searchQuery($relations)->get();
        if (count($projects) > 0) {
            $res = 0;
            foreach ($projects as $val) {
                $count = ProjectMentor::where('project_id', $val->id)->count();
                $res += $count;
            }
            return $res;
        }
        return 0;
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_associated_enrollments(array $relations = []): mixed
    {
        $enrollments = $this->searchQuery($relations)->get();
        if (count($enrollments)) {
            $res = 0;
            foreach ($enrollments as $value) {
                $count = Enrollment::where('course_id', $value->course_id)
                    ->where('batch_id', $value->batch_id)
                    ->count();
                $res += $count;
            }
            return $res;
        }
        return 0;
        return $this->searchQuery($relations)
            ->where('status', '=', Course::STATUS_PENDING)
            ->count();
    }
}

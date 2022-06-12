<?php

namespace Modules\ProjectManagement\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\ProjectManagement\Entities\Project;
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
     * @return LengthAwarePaginator
     */
    public function allWithFilters(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQuery($relations)->paginate($count, $columns);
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
            ->with($relations)
            ->latest();
    }

    /**
     * @param $courseId
     * @param $batchId
     * @return Model|null
     */
    public function projectWithSpecificCourseAndBatch(
        $courseId,
        $batchId
    ): ?Model {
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
    public function checkDuplicateProjectName(
        $projectName
    ): mixed{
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
    ): mixed{
        return $this->model
            ::query()
            ->where('name', $projectName)
            ->where('id','!=', $projectId)
            ->count();
    }
}

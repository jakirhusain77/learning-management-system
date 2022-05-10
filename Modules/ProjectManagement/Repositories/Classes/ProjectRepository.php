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
    public function allWithSearch(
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
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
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
}

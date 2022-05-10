<?php

namespace Modules\ProjectManagement\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\ProjectManagement\Entities\ProjectCategory;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectCategoryRepositoryInterface;

class ProjectCategoryRepository extends BaseRepository implements
    ProjectCategoryRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param ProjectCategory $model
     */
    public function __construct(ProjectCategory $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return Collection
     */
    public function allActive(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): Collection {
        return $this->searchQuery($relations)
            ->where('status', ProjectCategory::STATUS_ACTIVE)
            ->get($columns);
    }

    private function searchQuery($relations): Builder
    {
        return $this->model
            ::query()
            ->with($relations)
            ->latest();
    }
}

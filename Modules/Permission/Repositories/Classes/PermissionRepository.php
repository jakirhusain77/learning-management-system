<?php

namespace Modules\Permission\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Modules\Permission\Entities\Permission;
use Modules\Permission\Repositories\Interfaces\PermissionRepositoryInterface;

class PermissionRepository extends BaseRepository implements
    PermissionRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Permission $model
     */
    public function __construct(Permission $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection {
        return $this->model->with($relations)->get($columns);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return Collection
     */
    public function allPermissionsWhichAreOnlyParent(
        array $columns = ['*'],
        array $relations = []
    ): Collection {
        return $this->model
            ->query()
            ->whereNull('parent_id')
            ->with($relations)
            ->get($columns);
    }
}

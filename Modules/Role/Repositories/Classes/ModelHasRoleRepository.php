<?php

namespace Modules\Role\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\Role\Entities\ModelHasRole;
use Modules\Role\Repositories\Interfaces\ModelHasRoleRepositoryInterface;

class ModelHasRoleRepository extends BaseRepository implements
    ModelHasRoleRepositoryInterface
{
    /**
     * RoleRepository constructor.
     *
     * @param ModelHasRole $model
     */
    public function __construct(ModelHasRole $model)
    {
        parent::__construct($model);
    }

    /**
     * @param int $currentId
     * @param int $newId
     * @return int
     */
    public function updateTheRolesToNew(int $currentId, int $newId): int
    {
        return $this->model
            ->query()
            ->where('role_id', $currentId)
            ->update(['role_id' => $newId]);
    }
}

<?php

namespace Modules\User\Repositories\RepositoryClasses;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\User\Entities\UserJobRoleMapping;
use Modules\User\Repositories\Interfaces\JobRoleMappingRepositoryInterface;

class JobRoleMappingRepository extends BaseRepository implements
    JobRoleMappingRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param UserJobRoleMapping $model
     */
    public function __construct(UserJobRoleMapping $model)
    {
        parent::__construct($model);
    }

    /**
     * @param $id
     * @return mixed
     */
    public function deleteJobRoleMapping($id): mixed
    {
        return $this->model
            ->query()
            ->where('user_id', $id)
            ->delete();
    }
}

<?php

namespace Modules\JobRole\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\JobRole\Entities\JobRole;
use Modules\JobRole\Repositories\Interfaces\JobRoleRepositoryInterface;

class JobRoleRepository extends BaseRepository implements
    JobRoleRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param JobRole $model
     */
    public function __construct(JobRole $model)
    {
        parent::__construct($model);
    }
}

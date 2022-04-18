<?php

namespace Modules\User\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface JobRoleMappingRepositoryInterface
{
    /**
     * @param $id
     * @return mixed
     */
    public function deleteJobRoleMapping($id): mixed;
}

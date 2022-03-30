<?php

namespace Modules\JobRole\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface JobRoleRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function searchJobRoles(
        array $columns = ['id', 'title']
    ): Collection;
}

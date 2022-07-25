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

    /**
     * @param array $columns
     * @return int
     */
    public function searchJobRoleCount(
        array $columns = []
    ): int;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchJobRolesWithArray(
        array $columns = ['id', 'title']
    ): Collection;
}

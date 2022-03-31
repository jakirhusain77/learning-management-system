<?php

namespace Modules\Permission\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface PermissionRepositoryInterface
{
    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return Collection
     */
    public function allPermissionsWhichAreOnlyParent(
        array $columns = ['*'],
        array $relations = []
    ): Collection;
}

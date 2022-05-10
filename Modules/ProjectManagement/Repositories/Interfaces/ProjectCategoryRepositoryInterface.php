<?php

namespace Modules\ProjectManagement\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface ProjectCategoryRepositoryInterface
{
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
    ): Collection;
}

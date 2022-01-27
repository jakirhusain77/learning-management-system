<?php

namespace Modules\Role\Repositories\Interfaces;

interface RoleRepositoryInterface
{
    /**
     * @param $search
     * @param array|string[] $columns
     * @param int $rows
     * @return mixed
     */
    public function allWithSearch(
        $search,
        array $columns = ['*'],
        int $rows = 15
    );
}

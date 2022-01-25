<?php

namespace Modules\User\Repositories\Interfaces;

interface UserRepositoryInterface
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

    /**
     * @param $id
     * @return mixed
     */
    public function changeStatusDisabled($id);
}

<?php

namespace Modules\User\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserRepositoryInterface
{
    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;

    /**
     * @param $id
     * @return mixed
     */
    public function changeStatusDisabled($id);

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchEvaluators(
        array $columns = ['id', 'first_name', 'last_name']
    ): Collection;
}

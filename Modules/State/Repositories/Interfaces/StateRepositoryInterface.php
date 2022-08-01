<?php

namespace Modules\State\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface StateRepositoryInterface

{  

/**
     * @param array $columns
     * @return Collection
     */
    public function searchStates(
        array $columns = ['id', 'short', 'common_name', 'name']
    ): Collection;

     /**
     * @return Collection
     */
    public function getAllState(): Collection;

    /**
     * @param array $columns
     * @return int
     */
    public function searchStatesCount(
        array $columns = []
    ): int;
}

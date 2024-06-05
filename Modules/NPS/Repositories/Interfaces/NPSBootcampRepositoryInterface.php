<?php

namespace Modules\NPS\Repositories\Interfaces;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface NPSBootcampRepositoryInterface
{
   
   /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @param string $order
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator;

   /**
     * @param array $columns
     * @return Collection
     */
    public function searchNPSReasonsWithArray(
        array $columns = ['id', 'question', 'created_at', 'updated_at']
    ): Collection;
}

<?php

namespace Modules\NPS\Repositories\Interfaces;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface NPSPackageRepositoryInterface
{
   
   /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @param string $order
     * @return Paginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): Paginator;


    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int;


    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;


     /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;


    public function allWithSearchTotal(array $relations = []): mixed;


    public function calculateTotals(array $relations = []): mixed;


}

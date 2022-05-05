<?php

namespace Modules\Class\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

interface ClassRepositoryInterface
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
    * @param array|string[] $columns
    * @param array $relations
    * @return mixed
    */
   public function allWithSearchWithOutPgination(
       array $columns = ['*'],
       array $relations = []
   ): mixed;


}
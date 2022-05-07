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

   /**
     * @param $class_id 
     * @param $class_start 
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allClassDetailsWithSearch(
        $class_id,
        $class_start,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;

    /**
    * @param $class_id 
    * @param $class_start 
    * @param array|string[] $columns
    * @param array $relations
    * @return mixed
    */
   public function allClassDetailsWithSearchWithOutPgination(
        $class_id,
        $class_start,
        array $columns = ['*'],
        array $relations = []
    ): mixed;



}
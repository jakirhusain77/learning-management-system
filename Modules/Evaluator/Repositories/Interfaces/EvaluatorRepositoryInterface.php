<?php

namespace Modules\Evaluator\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface EvaluatorRepositoryInterface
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
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function getEvaluator(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;
    

}

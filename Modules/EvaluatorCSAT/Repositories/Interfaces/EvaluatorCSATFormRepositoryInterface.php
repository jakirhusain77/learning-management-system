<?php

namespace Modules\EvaluatorCSAT\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface EvaluatorCSATFormRepositoryInterface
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
     * @return mixed
     */
    public function graphSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param $student_id
     * @param $class_date_relation_id
     * Display a listing of the resource.
     * @return mixed
     */
    public function checkIfDuplicate($student_id,$evaluator_date_relation_id): mixed;


}

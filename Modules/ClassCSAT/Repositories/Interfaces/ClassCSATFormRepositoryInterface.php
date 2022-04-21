<?php

namespace Modules\ClassCSAT\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ClassCSATFormRepositoryInterface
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
    public function checkIfDuplicate($student_id,$class_date_relation_id): mixed;


}

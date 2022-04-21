<?php

namespace Modules\AssignmentCSAT\Repositories\Interfaces;

interface AssignmentCSATFormReasonsRepositoryInterface
{
   /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed;
}
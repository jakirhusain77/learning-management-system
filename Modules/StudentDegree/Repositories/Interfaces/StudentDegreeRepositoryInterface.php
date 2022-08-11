<?php

namespace Modules\StudentDegree\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface StudentDegreeRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudentDegree(
        array $columns = ['id', 'short', 'common_name', 'name']
    ): Collection;

     /**
     * @return Collection
     */
    public function getAllStudentDegree(): Collection;

    /**
     * @param array $relations
     * @return int
     */
    public function searchDegreeCount(array $relations = []): int;

}

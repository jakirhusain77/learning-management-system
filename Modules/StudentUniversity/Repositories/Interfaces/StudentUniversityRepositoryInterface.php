<?php

namespace Modules\StudentUniversity\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface StudentUniversityRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudentUniversity(
        array $columns = ['id', 'short', 'common_name', 'name']
    ): Collection;

     /**
     * @return Collection
     */
    public function getAllStudentUniversity(): Collection;

    /**
     * @param array $relations
     * @return int
     */
    public function searchUniversityCount(array $relations = []): int;

}

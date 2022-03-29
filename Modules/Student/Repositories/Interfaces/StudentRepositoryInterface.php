<?php

namespace Modules\Student\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface StudentRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudentsWithCustomResponse(
        array $columns = ['id', 'name', 'reg_code']
    ): Collection;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudents(
        array $columns = ['id', 'full_name']
    ): Collection;
}

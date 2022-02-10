<?php

namespace Modules\Course\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface CourseMentorMappingRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function allWithOutPagination(array $columns = ['*']): Collection;
}

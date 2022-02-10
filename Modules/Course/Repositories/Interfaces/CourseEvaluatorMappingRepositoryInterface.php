<?php

namespace Modules\Course\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface CourseEvaluatorMappingRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function allWithOutPagination(array $columns = ['*']): Collection;
}

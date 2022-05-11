<?php

namespace Modules\StudentDashboard\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface StudentDashboardInterface
{
  /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function getTopperData(
      array $columns = ['*'],
      array $relations = []
  ): mixed;
}

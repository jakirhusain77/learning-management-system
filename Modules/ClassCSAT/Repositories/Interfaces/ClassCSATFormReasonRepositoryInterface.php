<?php

namespace Modules\ClassCSAT\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ClassCSATFormReasonRepositoryInterface
{
   /**
     * @param $studentId
     * @param $questionId
     * @param string[] $columns
     * @return Collection
     */
    public function questions(
        array $columns = ['*']
    ): Collection;
}

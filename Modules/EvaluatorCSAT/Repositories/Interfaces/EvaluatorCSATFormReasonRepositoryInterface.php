<?php

namespace Modules\EvaluatorCSAT\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface EvaluatorCSATFormReasonRepositoryInterface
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

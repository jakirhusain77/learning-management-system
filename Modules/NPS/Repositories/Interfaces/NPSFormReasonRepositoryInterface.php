<?php

namespace Modules\NPS\Repositories\Interfaces;
use Illuminate\Support\Collection;

interface NPSFormReasonRepositoryInterface
{
   /**
     * @param array $columns
     * @return Collection
     */
    public function searchNPSReasonsWithArray(
        array $columns = ['id', 'question', 'created_at', 'updated_at']
    ): Collection;
}

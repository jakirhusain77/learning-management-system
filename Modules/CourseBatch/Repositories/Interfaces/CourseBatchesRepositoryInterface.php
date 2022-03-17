<?php

namespace Modules\CourseBatch\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface CourseBatchesRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function searchBatches(
        array $columns = ['id', 'batch_date']
    ): Collection;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchBatchesWithArray(
        array $columns = ['id', 'batch_date']
    ): Collection;
}

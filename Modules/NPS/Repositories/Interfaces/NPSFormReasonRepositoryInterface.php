<?php

namespace Modules\NPS\Repositories\Interfaces;
use Illuminate\Support\Collection;

interface NPSFormReasonRepositoryInterface
{
    /**
     * @param array|string[] $columns
     * @return Collection
     */
    public function getNPSReasonListing(
        array $columns = ['*']
    ): Collection;

    /**
     * @param array $relations
     * @return int
     */
    public function NPSReasonCount(array $relations = []): int;

   /**
     * @param array $columns
     * @return Collection
     */
    public function searchNPSReasonsWithArray(
        array $columns = ['id', 'question', 'created_at', 'updated_at']
    ): Collection;
}

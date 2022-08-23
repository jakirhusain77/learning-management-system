<?php

namespace Modules\Topic\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TopicRepositoryInterface
{
    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchTopics(array $columns = ['id', 'title']): Collection;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchTopicsCount(array $columns = []): int;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchTopicsWithArray(
        array $columns = ['id', 'title']
    ): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_topic(array $relations = []): mixed;
}

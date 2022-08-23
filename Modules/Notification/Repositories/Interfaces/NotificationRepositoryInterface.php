<?php

namespace Modules\Notification\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface NotificationRepositoryInterface
{
    /**
     * @param array|string[] $columns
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
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCategories(
        array $columns = ['id', 'title', 'colour']
    ): Collection;

    /**
     * @param array $relations
     * @return int
     */
    public function searchCategoriesCount(array $relations = []): int;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchTags(array $columns = ['id', 'title']): Collection;

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @param $data
     * @return LengthAwarePaginator
     */
    public function allStudentWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;

    /**
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_notification(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_pending_notification(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_sent_notification(array $relations = []): mixed;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCategoriesWithArray(
        array $columns = ['id', 'title', 'colour']
    ): Collection;

    public function comment_get(
        $notification_id,
        $parent_id = null,
        array $columns = ['*'],
        array $relations = []
    ): mixed;
}

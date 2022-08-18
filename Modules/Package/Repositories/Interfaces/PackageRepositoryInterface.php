<?php

namespace Modules\Package\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PackageRepositoryInterface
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
    public function searchPackages(array $columns = ['id', 'name']): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function searchPackagesCount(array $relations = []): mixed;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchPackagesWithArray(
        array $columns = ['id', 'name']
    ): Collection;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchPackagesWithCourses(
        array $columns = ['id', 'name']
    ): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_package(array $relations = []): mixed;
}

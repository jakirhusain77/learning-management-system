<?php

namespace Modules\Package\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface PackageRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function searchPackages(array $columns = ['id', 'name']): Collection;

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
}

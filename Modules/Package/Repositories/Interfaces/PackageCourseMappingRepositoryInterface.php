<?php

namespace Modules\Package\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface PackageCourseMappingRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function allWithOutPagination(array $columns = ['*']): Collection;

    /**
     * @param $id
     * @return mixed
     */
    public function deleteAllRecordsWithId($id): mixed;
}

<?php

namespace Modules\Package\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface PackageCourseMappingRepositoryInterface
{
    /**
     * @param $id
     * @return mixed
     */
    public function deleteAllRecordsWithId($id): mixed;

    /**
     * @param $packageId
     * @return Collection
     */
    public function coursesWithSpecificPackage($packageId): Collection;
}

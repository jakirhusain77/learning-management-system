<?php

namespace Modules\Package\Repositories\Interfaces;

interface PackageCourseMappingRepositoryInterface
{
    /**
     * @param $id
     * @return mixed
     */
    public function deleteAllRecordsWithId($id): mixed;
}

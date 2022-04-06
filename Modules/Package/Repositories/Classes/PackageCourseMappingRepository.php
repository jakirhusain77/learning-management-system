<?php

namespace Modules\Package\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Modules\Package\Entities\PackageCourseMapping;
use Modules\Package\Repositories\Interfaces\PackageCourseMappingRepositoryInterface;

class PackageCourseMappingRepository extends BaseRepository implements
    PackageCourseMappingRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param PackageCourseMapping $model
     */
    public function __construct(PackageCourseMapping $model)
    {
        parent::__construct($model);
    }

    /**
     * @param $packageId
     * @return Collection
     */
    public function coursesWithSpecificPackage($packageId): Collection
    {
        return $this->model
            ::query()
            ->where('package_id', $packageId)
            ->get(['id', 'course_id']);
    }

    /**
     * @param $id
     * @return mixed
     */
    public function deleteAllRecordsWithId($id): mixed
    {
        return $this->model
            ::query()
            ->where('package_id', $id)
            ->delete();
    }
}

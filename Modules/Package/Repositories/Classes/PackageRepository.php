<?php

namespace Modules\Package\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Package\Entities\Package;
use Modules\Package\Repositories\Interfaces\PackageRepositoryInterface;

class PackageRepository extends BaseRepository implements
    PackageRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Package $model
     */
    public function __construct(Package $model)
    {
        parent::__construct($model);
    }
}

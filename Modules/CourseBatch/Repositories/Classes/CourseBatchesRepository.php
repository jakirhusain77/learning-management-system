<?php

namespace Modules\CourseBatch\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseBatch\Repositories\Interfaces\CourseBatchesRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;

class CourseBatchesRepository extends BaseRepository implements
    CourseBatchesRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param CourseBatch $model
     */
    public function __construct(CourseBatch $model)
    {
        parent::__construct($model);
    }
}

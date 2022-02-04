<?php

namespace Modules\CourseCriteria\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Modules\CourseCriteria\Repositories\Interfaces\CourseCriteriaRepositoryInterface;
use Modules\CourseCriteria\Entities\CourseCriteria;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;

class CourseCriteriaRepository extends BaseRepository implements
    CourseCriteriaRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param CourseCriteria $model
     */
    public function __construct(CourseCriteria $model)
    {
        parent::__construct($model);
    }
}

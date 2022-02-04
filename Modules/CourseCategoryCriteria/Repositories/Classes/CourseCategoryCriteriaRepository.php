<?php

namespace Modules\CourseCategoryCriteria\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Modules\CourseCategoryCriteria\Entities\CourseCategoryCriteria;
use Modules\CourseCategoryCriteria\Repositories\Interfaces\CourseCategoryCriteriaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;

class CourseCategoryCriteriaRepository extends BaseRepository implements
    CourseCategoryCriteriaRepositoryInterface
{
    /**
     * UserRepository construct or.
     *
     * @param CourseCategoryCriteria $model
     */
    public function __construct(CourseCategoryCriteria $model)
    {
        parent::__construct($model);
    }
}

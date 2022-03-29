<?php

namespace Modules\CourseCategory\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCategory\Repositories\Interfaces\CourseCategoryRepositoryInterface;
use Spatie\Permission\Models\Permission;

class CourseCategoryRepository extends BaseRepository implements
    CourseCategoryRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param CourseCategory $model
     */
    public function __construct(CourseCategory $model)
    {
        parent::__construct($model);
    }
}

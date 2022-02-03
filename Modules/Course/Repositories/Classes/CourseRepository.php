<?php

namespace Modules\Course\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\Course\Entities\Course;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;

class CourseRepository extends BaseRepository implements
    CourseRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Course $model
     */
    public function __construct(Course $model)
    {
        parent::__construct($model);
    }
}

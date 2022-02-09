<?php

namespace Modules\Course\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\Course\Entities\Course;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;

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

<?php

namespace Modules\BookMaster\Repositories\Classes;

use App\Models\CourseBook;
use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\BookMaster\Entities\BookCourseMapping;
use Modules\BookMaster\Entities\BookMaster;
use Modules\BookMaster\Repositories\Interfaces\BookCourseMappingRepositoryInterface;
use Modules\BookMaster\Repositories\Interfaces\BookMasterRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;

class BookCourseMappingRepository extends BaseRepository implements
BookCourseMappingRepositoryInterface
{
    /**
     * BookMaster Repository constructor.
     *
     * @param BookMaster $model
     */
    public function __construct(CourseBook $model)
    {
        parent::__construct($model);
    }
}

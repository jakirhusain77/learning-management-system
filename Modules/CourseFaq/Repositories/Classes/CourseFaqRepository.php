<?php

namespace Modules\CourseFaq\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\CourseFaq\Entities\CourseFaq;
use Modules\CourseFaq\Repositories\Interfaces\CourseFaqRepositoryInterface;
use Spatie\Permission\Models\Permission;

class CourseFaqRepository extends BaseRepository implements
    CourseFaqRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param CourseFaq $model
     */
    public function __construct(CourseFaq $model)
    {
        parent::__construct($model);
    }
}

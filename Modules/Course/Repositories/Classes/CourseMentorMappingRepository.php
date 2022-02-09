<?php

namespace Modules\Course\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Modules\Course\Entities\CourseMentorMapping;
use Modules\Course\Repositories\Interfaces\CourseMentorMappingRepositoryInterface;

class CourseMentorMappingRepository extends BaseRepository implements
    CourseMentorMappingRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param CourseMentorMapping $model
     */
    public function __construct(CourseMentorMapping $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function allWithOutPagination(array $columns = ['*']): Collection
    {
        return $this->model->all($columns);
    }
}

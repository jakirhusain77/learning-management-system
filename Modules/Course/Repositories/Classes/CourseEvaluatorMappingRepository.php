<?php

namespace Modules\Course\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Modules\Course\Entities\CourseEvaluatorMapping;
use Modules\Course\Repositories\Interfaces\CourseEvaluatorMappingRepositoryInterface;

class CourseEvaluatorMappingRepository extends BaseRepository implements
    CourseEvaluatorMappingRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param CourseEvaluatorMapping $model
     */
    public function __construct(CourseEvaluatorMapping $model)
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

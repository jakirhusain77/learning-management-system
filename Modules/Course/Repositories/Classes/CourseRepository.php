<?php

namespace Modules\Course\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourses(
        array $columns = ['id', 'course_name']
    ): Collection {
        return $this->model
            ->query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere(
                        'course_name',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
            )
            ->limit(20)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCoursesWithArray(
        array $columns = ['id', 'course_name']
    ): Collection {
        return $this->model
            ->query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder->whereIn(
                    'id',
                    request('search')
                )
            )
            ->get($columns);
    }
}

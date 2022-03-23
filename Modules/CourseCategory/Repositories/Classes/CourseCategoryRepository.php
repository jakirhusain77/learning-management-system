<?php

namespace Modules\CourseCategory\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCategory\Repositories\Interfaces\CourseCategoryRepositoryInterface;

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

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourseCategories(
        array $columns = ['id', 'category_name']
    ): Collection {
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'category_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->limit(10)
            ->get($columns);
    }
}

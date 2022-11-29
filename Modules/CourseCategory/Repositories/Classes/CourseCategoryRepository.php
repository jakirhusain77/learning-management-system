<?php

namespace Modules\CourseCategory\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int   $count = 15
    ): CursorPaginator
    {
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->where(
                        'category_name',
                        'like',
                        '%' . '%' . request('search') . '%'
                    );
                })
            )
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourseCategories(
        array $columns = ['id', 'category_name']
    ): Collection
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ::query()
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
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourseCategoryCount(array $columns = []): int
    {
        return $this->model
            ::query()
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
            ->count();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourseCategoriesWithArray(
        array $columns = ['id', 'category_name']
    ): Collection
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->whereIn(
                    'id',
                    request('search')
                )
            )
            ->get($columns);
    }

    /**
     * @return Collection
     */
    public function categoriesWithCourses(): Collection
    {
        return $this->model
            ::query()
            ->has('courses')
            ->get(['id', 'category_name']);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_course_category(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_active_course_category(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '=', CourseCategory::ACTIVE)
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_deactive_course_category(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '!=', CourseCategory::ACTIVE)
            ->count();
    }
}

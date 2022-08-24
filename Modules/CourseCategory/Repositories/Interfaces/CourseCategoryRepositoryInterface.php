<?php

namespace Modules\CourseCategory\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CourseCategoryRepositoryInterface
{
    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator;

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourseCategories(
        array $columns = ['id', 'category_name']
    ): Collection;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourseCategoryCount(array $columns = []): int;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourseCategoriesWithArray(
        array $columns = ['id', 'category_name']
    ): Collection;

    /**
     * @return Collection
     */
    public function categoriesWithCourses(): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_course_category(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_active_course_category(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_deactive_course_category(
        array $relations = []
    ): mixed;
}

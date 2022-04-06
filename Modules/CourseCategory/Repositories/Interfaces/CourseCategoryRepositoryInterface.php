<?php

namespace Modules\CourseCategory\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CourseCategoryRepositoryInterface
{
    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourseCategories(
        array $columns = ['id', 'category_name']
    ): Collection;

    /**
     * @return Collection
     */
    public function categoriesWithCourses(): Collection;
}

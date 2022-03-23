<?php

namespace Modules\CourseCategory\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface CourseCategoryRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourseCategories(
        array $columns = ['id', 'category_name']
    ): Collection;
}

<?php

namespace Modules\Course\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface CourseRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourses(
        array $columns = ['id', 'course_name']
    ): Collection;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCoursesWithArray(
        array $columns = ['id', 'course_name']
    ): Collection;

    /**
     * @param int $currentId
     * @param int $newId
     * @return int
     */
    public function updateTheCourseCategoriesToNew(
        int $currentId,
        int $newId
    ): int;
}

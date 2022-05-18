<?php

namespace Modules\Course\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CourseRepositoryInterface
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

    /**
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function coursesWithAssignmentCount(
        int $count = 15
    ): LengthAwarePaginator;

    /**
     * @return Collection
     */
    public function topCoursesWithAssignmentPending(): Collection;
}

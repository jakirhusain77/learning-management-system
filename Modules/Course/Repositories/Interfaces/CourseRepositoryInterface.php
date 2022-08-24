<?php

namespace Modules\Course\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface CourseRepositoryInterface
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
        int   $count = 15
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
        int   $id,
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
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchBootcampCourseWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchBootcampCourseCountWithNextPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchBootcampCourseCountWithPreviousPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function bootcampCourse(
        array $columns = ['*'],
        array $relations = [],
        int   $count = 15
    ): CursorPaginator;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourses(
        array $columns = ['id', 'course_name']
    ): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function searchCoursesCount(array $relations = []): mixed;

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
     * @return CursorPaginator
     */
    public function coursesWithAssignmentCount(
        int $count = 15,
        array $columns = ['id', 'status', 'course_name', 'duration_days']
    ): CursorPaginator;

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCountForCourseIndexForAssignmentLibrary(
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursorForCourseIndexForAssignmentLibrary(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;
    
    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursorForCourseIndexForAssignmentLibrary(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;  

    /**
     * @param array $relations
     * @return mixed
     */
    public function coursesWithAssignmentCountTotal(array $relations = []): mixed;

    /**
     * @return Collection
     */
    public function topCoursesWithAssignmentPending(): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_course(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_active(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_deactive(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_assignment(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_course_bootcamp(array $relations = []): mixed;
}

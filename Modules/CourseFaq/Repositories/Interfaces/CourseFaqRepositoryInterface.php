<?php

namespace Modules\CourseFaq\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CourseFaqRepositoryInterface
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
     * @param int $count
     * @param int $courseId
     * @return CursorPaginator
     */
    public function searchSpecificCourseFaqs(
        int $courseId,
        array $columns = ['*'],
        int $count = 15
    ): CursorPaginator;

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCourseFaqsCount(
        int $courseId,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountCourseFaqsWithNextPageCursor(
        int $courseId,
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
    public function allWithSearchCountCourseFaqsWithPreviousPageCursor(
        int $courseId,
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $courseId
     * @return mixed
     */
    public function searchSpecificCourseFaqsTotal(int $courseId): mixed;
}

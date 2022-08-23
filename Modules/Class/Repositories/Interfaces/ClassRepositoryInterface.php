<?php

namespace Modules\Class\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

interface ClassRepositoryInterface
{

    /**
     * @param array|string[] $columns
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
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed;

    /**
     * @param $class_id
     * @param $date
     * @param array $relations
     * @return mixed
     */
    public function allClassDetailsWithSearchTotal($class_id, $date, array $relations = []): mixed;


    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchWithOutPgination(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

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
     * @param string $class_start
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        string $class_start,
        array  $columns = ['*'],
        array  $relations = []
    ): int;

    /**
     * @param string $class_start
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        string $class_start,
        array  $columns = ['*'],
        array  $relations = []
    ): int;


    /**
     * @param mixed $class_id
     * @param mixed $date
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function classDetailsWithOutPaginationCount(
        mixed $class_id,
        mixed $date,
        array $columns = ['*'],
        array $relations = [],
    ): int;

    /**
     * @param int $id
     * @param mixed $class_id
     * @param mixed $date
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function classDetailsCountWithNextPageCursor(
        int   $id,
        mixed $class_id,
        mixed $date,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param int $id
     * @param mixed $class_id
     * @param mixed $date
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function classDetailsCountWithPreviousPageCursor(
        int   $id,
        mixed $class_id,
        mixed $date,
        array $columns = ['*'],
        array $relations = []
    ): int;


    /**
     * @param $class_id
     * @param $date
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allClassDetailsWithSearch(
        $class_id,
        $date,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator;

    /**
     * @param $class_id
     * @param $date
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function allClassDetailsWithSearchWithOutPgination(
        $class_id,
        $date,
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getZoomUsers(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param $email
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function checkZoomUsers(
        $email,
        array $columns = ['*'],
        array $relations = []
    ): mixed;


    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getCancelledClass(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getRescheduledClass(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getTotalStudent(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getTotalAttendedStudent(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getTotalAbsentStudent(
        array $columns = ['*'],
        array $relations = []
    ): mixed;


    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getUpcomingClass(
        array $columns = ['*'],
        array $relations = []
    ): mixed;


    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function getCompletedClass(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchClassesWithArray(
        array $columns = ['*']
    ): Collection;


}

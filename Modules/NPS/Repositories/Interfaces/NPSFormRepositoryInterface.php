<?php

namespace Modules\NPS\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface NPSFormRepositoryInterface
{
  /**
     * @param $id
     * @param $survey_type
     * @return mixed
     */
    public function getNPSData($id,$survey_type): mixed;

    /**
     * @param $id
     * @param $course_id
     * @param $batch_id
     * @param $survey_type
     * @return mixed
     */
    public function checkIfDuplicate($id,$survey_type,$course_id,$batch_id): mixed;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function getList(
        array $columns = ['*'],
        array $relations = [],
        int $count = 3
    ): LengthAwarePaginator;

     /**
     * @param array|string[] $columns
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
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch1(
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
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount1(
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
    public function allWithSearchCountWithNextPageCursor1(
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
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor1(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal1(array $relations = []): mixed;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function graphSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed;


    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function graphSearch1(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function allWithoutPaginationSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed;

    public function completed_enrollment(): mixed;

    public function historical_date_range(): mixed;
}

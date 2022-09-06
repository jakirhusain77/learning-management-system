<?php

namespace Modules\StudentProfile\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface StudentProfileRepositoryInterface
{
  /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function getStudentData(
      array $columns = ['*'],
      array $relations = []
  ): mixed;

  /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function getProfile(
      array $columns = ['*'],
      array $relations = []
  ): mixed;

   /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function personal_info(
      array $columns = ['*'],
      array $relations = []
  ): mixed;
}

<?php

namespace Modules\Course\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface CourseInstructorMappingRepositoryInterface
{
    /**
     * @param array $columns
     * @param int $courseId
     * @return Collection
     */
    public function allWithSpecificCourseWithOutPagination(
        int $courseId,
        array $columns = ['*']
    ): Collection;

    /**
     * @param $id
     * @return mixed
     */
    public function deleteAllRecordsWithSpecificCourseID($id): mixed;
}

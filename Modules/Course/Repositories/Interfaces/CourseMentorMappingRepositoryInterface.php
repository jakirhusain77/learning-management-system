<?php

namespace Modules\Course\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface CourseMentorMappingRepositoryInterface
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
}

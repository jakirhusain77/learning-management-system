<?php

namespace Modules\Course\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Modules\Course\Entities\CourseInstructorMapping;
use Modules\Course\Repositories\Interfaces\CourseInstructorMappingRepositoryInterface;

class CourseInstructorMappingRepository extends BaseRepository implements
    CourseInstructorMappingRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param CourseInstructorMapping $model
     */
    public function __construct(CourseInstructorMapping $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @param int $courseId
     * @return Collection
     */
    public function allWithSpecificCourseWithOutPagination(
        int $courseId,
        array $columns = ['*']
    ): Collection {
        return $this->model
            ::query()
            ->where('course_id', $courseId)
            ->get($columns);
    }

    /**
     * @param $id
     * @return mixed
     */
    public function deleteAllRecordsWithSpecificCourseID($id): mixed
    {
        return $this->model
            ::query()
            ->where('course_id', $id)
            ->delete();
    }
}

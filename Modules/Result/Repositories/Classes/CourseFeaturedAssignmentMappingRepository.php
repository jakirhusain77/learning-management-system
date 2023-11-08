<?php

namespace Modules\Result\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\Result\Repositories\Interfaces\CourseFeaturedAssignmentMappingRepositoryInterface;

class CourseFeaturedAssignmentMappingRepository extends BaseRepository implements
CourseFeaturedAssignmentMappingRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param CourseFeaturedAssignmentMapping $model
     */
    public function __construct(CourseFeaturedAssignmentMapping $model)
    {
        parent::__construct($model);
    }

    /**
     * @param $topic_id
     * @param $course_id
     * @param $batch_id
     * @return mixed
     */
    public function checkFeatureAlreadyDone($topic_id,$course_id,$batch_id): mixed{
        return $this->model
            ::query()
            ->where('status',1)
            ->where('topic_id',$topic_id)
            ->where('course_id',$course_id)
            ->where('batch_id',$batch_id)
            ->count();
    }

    /**
     * @param $topic_id
     * @param $course_id
     * @param $batch_id
     * @return mixed
     */
    public function getDuplicatFeatureResultId($topic_id,$course_id,$batch_id): mixed{
        return $this->model
            ::query()
            ->where('status',1)
            ->where('topic_id',$topic_id)
            ->where('course_id',$course_id)
            ->where('batch_id',$batch_id)
            ->get();
    }
}

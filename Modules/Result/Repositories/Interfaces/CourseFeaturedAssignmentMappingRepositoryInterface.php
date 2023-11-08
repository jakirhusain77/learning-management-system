<?php

namespace Modules\Result\Repositories\Interfaces;

interface CourseFeaturedAssignmentMappingRepositoryInterface
{
     /**
     * @param $topic_id
     * @param $course_id
     * @param $batch_id
     * @return mixed
     */
    public function checkFeatureAlreadyDone($topic_id,$course_id,$batch_id): mixed;

     /**
     * @param $topic_id
     * @param $course_id
     * @param $batch_id
     * @return mixed
     */
    public function getDuplicatFeatureResultId($topic_id,$course_id,$batch_id): mixed;
}

<?php

namespace Modules\Result\Repositories\Interfaces;

interface CourseFeaturedAssignmentMappingRepositoryInterface
{
     /**
     * @param $topic_id
     * @return mixed
     */
    public function checkFeatureAlreadyDone($topic_id): mixed;

     /**
     * @param $topic_id
     * @return mixed
     */
    public function getDuplicatFeatureResultId($topic_id): mixed;
}

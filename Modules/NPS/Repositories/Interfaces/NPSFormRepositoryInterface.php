<?php

namespace Modules\NPS\Repositories\Interfaces;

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
}

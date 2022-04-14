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
}

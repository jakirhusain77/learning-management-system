<?php

namespace Modules\NPS\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;

class NPSFormRepository extends BaseRepository implements
NPSFormRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param NPSForm $model
     */
    public function __construct(NPSForm $model)
    {
        parent::__construct($model);
    }

    /**
     * @param $id
     * @param $survey_type
     * @return mixed
     */
    public function getNPSData($id,$survey_type): mixed
    {
        return $this->model
            ::query()
            ->where('enrollment_id', $id)
            ->where('survey_type', $survey_type)
            ->count();
    }

    /**
     * @param $id
     * @param $course_id
     * @param $batch_id
     * @param $survey_type
     * @return mixed
     */
    public function checkIfDuplicate($id,$survey_type,$course_id,$batch_id): mixed
    {
        return $this->model
            ::query()
            ->where('student_id', $id)
            ->where('course_id', $course_id)
            ->where('batch_id', $batch_id)
            ->where('survey_type', $survey_type)
            ->count();
    }
}

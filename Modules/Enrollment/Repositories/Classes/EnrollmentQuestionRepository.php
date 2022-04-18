<?php

namespace Modules\Enrollment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentQuestionRepositoryInterface;

class EnrollmentQuestionRepository extends BaseRepository implements
    EnrollmentQuestionRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param EnrollmentQuestion $model
     */
    public function __construct(EnrollmentQuestion $model)
    {
        parent::__construct($model);
    }
}

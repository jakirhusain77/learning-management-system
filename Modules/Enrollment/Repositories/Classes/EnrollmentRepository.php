<?php

namespace Modules\Enrollment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;

class EnrollmentRepository extends BaseRepository implements
    EnrollmentRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Enrollment $model
     */
    public function __construct(Enrollment $model)
    {
        parent::__construct($model);
    }
}

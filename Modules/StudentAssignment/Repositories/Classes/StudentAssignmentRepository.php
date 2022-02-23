<?php

namespace Modules\StudentAssignment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;

class StudentAssignmentRepository extends BaseRepository implements
    StudentAssignmentRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param StudentAssignment $model
     */
    public function __construct(StudentAssignment $model)
    {
        parent::__construct($model);
    }
}

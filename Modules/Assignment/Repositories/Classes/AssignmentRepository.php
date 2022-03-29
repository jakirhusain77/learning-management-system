<?php

namespace Modules\Assignment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;

class AssignmentRepository extends BaseRepository implements
    AssignmentRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Assignment $model
     */
    public function __construct(Assignment $model)
    {
        parent::__construct($model);
    }
}

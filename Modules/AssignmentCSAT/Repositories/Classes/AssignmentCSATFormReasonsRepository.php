<?php

namespace Modules\AssignmentCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormReasonsRepositoryInterface;

class AssignmentCSATFormReasonsRepository extends BaseRepository implements
AssignmentCSATFormReasonsRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param AssignmentCSATFormReasons $model
     */
    public function __construct(AssignmentCSATFormReasons $model)
    {
        parent::__construct($model);
    }
}

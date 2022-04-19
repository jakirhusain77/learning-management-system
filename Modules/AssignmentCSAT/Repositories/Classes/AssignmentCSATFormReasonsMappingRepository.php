<?php

namespace Modules\AssignmentCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasonsMapping;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormReasonsMappingRepositoryInterface;

class AssignmentCSATFormReasonsMappingRepository extends BaseRepository implements
AssignmentCSATFormReasonsMappingRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param AssignmentCSATFormReasonsMapping $model
     */
    public function __construct(AssignmentCSATFormReasonsMapping $model)
    {
        parent::__construct($model);
    }
}

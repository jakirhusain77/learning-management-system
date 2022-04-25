<?php

namespace Modules\AssignmentSendingLog\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\AssignmentSendingLog\Repositories\Interfaces\AssignmentLogMappingRepositoryInterface;

class AssignmentLogMappingRepository extends BaseRepository implements
AssignmentLogMappingRepositoryInterface
{
    /**
     * Assignment Repository constructor.
     *
     * @param AssignmentLogMapping $model
     */
    public function __construct(AssignmentLogMapping $model)
    {
        parent::__construct($model);
    }

   
}

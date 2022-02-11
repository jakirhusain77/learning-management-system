<?php

namespace Modules\AssignmentTag\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\AssignmentTag\Entities\AssignmentTag;
use Modules\AssignmentTag\Repositories\Interfaces\AssignmentTagRepositoryInterface;

class AssignmentTagRepository extends BaseRepository implements
    AssignmentTagRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param AssignmentTag $model
     */
    public function __construct(AssignmentTag $model)
    {
        parent::__construct($model);
    }
}

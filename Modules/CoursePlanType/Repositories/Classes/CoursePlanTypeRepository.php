<?php

namespace Modules\CoursePlanType\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\CoursePlanType\Entities\CoursePlanType;
use Modules\CoursePlanType\Repositories\Interfaces\CoursePlanTypeRepositoryInterface;

class CoursePlanTypeRepository extends BaseRepository implements
    CoursePlanTypeRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param CoursePlanType $model
     */
    public function __construct(CoursePlanType $model)
    {
        parent::__construct($model);
    }
}

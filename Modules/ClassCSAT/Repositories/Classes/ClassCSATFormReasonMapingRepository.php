<?php

namespace Modules\ClassCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\ClassCSAT\Entities\ClassCSATFormReasonMaping;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormReasonMapingRepositoryMapingInterface;

class ClassCSATFormReasonMapingRepository extends BaseRepository implements
ClassCSATFormReasonMapingRepositoryMapingInterface
{
    /**
     * UserRepository constructor.
     *
     * @param ClassCSATFormReasonMaping $model
     */
    public function __construct(ClassCSATFormReasonMaping $model)
    {
        parent::__construct($model);
    }
}

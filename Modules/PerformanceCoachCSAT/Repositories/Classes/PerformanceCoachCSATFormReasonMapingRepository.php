<?php

namespace Modules\PerformanceCoachCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReasonMaping;
use Modules\PerformanceCoachCSAT\Repositories\Interfaces\PerformanceCoachCSATFormReasonMapingRepositoryInterface;

class PerformanceCoachCSATFormReasonMapingRepository extends BaseRepository implements
PerformanceCoachCSATFormReasonMapingRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param PerformanceCoachCSATFormReasonMaping $model
     */
    public function __construct(PerformanceCoachCSATFormReasonMaping $model)
    {
        parent::__construct($model);
    }
}

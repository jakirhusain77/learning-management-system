<?php

namespace Modules\PerformanceCoach\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Repositories\Interfaces\PerformanceCoachCallRepositoryInterface;
use Modules\Student\Entities\Student;

class PerformanceCoachCallRepository extends BaseRepository implements
    PerformanceCoachCallRepositoryInterface
{
    /**
     * PerformanceCoachCallScheduleRepository constructor.
     *
     * @param PerformanceCoachCallSchedule $model
     */
    public function __construct(PerformanceCoachCallSchedule $model)
    {
        parent::__construct($model);
    }
}

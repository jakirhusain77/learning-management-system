<?php

namespace Modules\EvaluatorCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReasonMaping;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonMapingRepositoryMapingInterface;

class EvaluatorCSATFormReasonMapingRepository extends BaseRepository implements
EvaluatorCSATFormReasonMapingRepositoryMapingInterface
{
    /**
     * UserRepository constructor.
     *
     * @param EvaluatorCSATFormReasonMaping $model
     */
    public function __construct(EvaluatorCSATFormReasonMaping $model)
    {
        parent::__construct($model);
    }
}

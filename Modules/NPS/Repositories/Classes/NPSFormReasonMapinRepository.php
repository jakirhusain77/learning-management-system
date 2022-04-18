<?php

namespace Modules\NPS\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\NPS\Entities\NPSFormReasonMaping;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonMapinRepositoryInterface;

class NPSFormReasonMapinRepository extends BaseRepository implements
NPSFormReasonMapinRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param NPSFormReasonMaping $model
     */
    public function __construct(NPSFormReasonMaping $model)
    {
        parent::__construct($model);
    }
}

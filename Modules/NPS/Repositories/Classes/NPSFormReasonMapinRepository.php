<?php

namespace Modules\NPS\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\NPS\Entities\NPSFormReason;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonMapinRepositoryInterface;

class NPSFormReasonMapinRepository extends BaseRepository implements
NPSFormReasonMapinRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param NPSFormReason $model
     */
    public function __construct(NPSFormReason $model)
    {
        parent::__construct($model);
    }
}

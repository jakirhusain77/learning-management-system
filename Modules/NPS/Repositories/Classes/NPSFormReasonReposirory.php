<?php

namespace Modules\NPS\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\NPS\Entities\NPSFormReason;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonRepositoryInterface;

class NPSFormReasonRepository extends BaseRepository implements
NPSFormReasonRepositoryInterface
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

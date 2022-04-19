<?php

namespace Modules\ClassCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormReasonRepositoryInterface;

class ClassCSATFormReasonRepository extends BaseRepository implements
ClassCSATFormReasonRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param ClassCSATFormReason $model
     */
    public function __construct(ClassCSATFormReason $model)
    {
        parent::__construct($model);
    }
}

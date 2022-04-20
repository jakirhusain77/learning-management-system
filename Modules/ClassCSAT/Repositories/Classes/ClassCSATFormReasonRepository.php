<?php

namespace Modules\ClassCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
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

    /**
     * @param $studentId
     * @param $questionId
     * @param string[] $columns
     * @return Collection
     */
    public function questions(
        array $columns = ['*']
    ): Collection {
        return $this->model
            ->query()
            ->get();
    }
}

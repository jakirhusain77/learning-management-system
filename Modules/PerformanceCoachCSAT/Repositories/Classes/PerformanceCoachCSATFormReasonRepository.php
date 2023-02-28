<?php

namespace Modules\PerformanceCoachCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATFormReason;
use Modules\PerformanceCoachCSAT\Repositories\Interfaces\PerformanceCoachCSATFormReasonRepositoryInterface;

class PerformanceCoachCSATFormReasonRepository extends BaseRepository implements
PerformanceCoachCSATFormReasonRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param PerformanceCoachCSATFormReason $model
     */
    public function __construct(PerformanceCoachCSATFormReason $model)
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
            ->when(
                !is_null(request('parent_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('parent_id', request('parent_id'))
                        ->orWhere('id',request('parent_id'));
                })
            )
            ->when(
                is_null(request('parent_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('parent_id', null);
                })
            )
            ->get();
    }
}

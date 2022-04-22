<?php

namespace Modules\EvaluatorCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReason;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonRepositoryInterface;

class EvaluatorCSATFormReasonRepository extends BaseRepository implements
EvaluatorCSATFormReasonRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param EvaluatorCSATFormReason $model
     */
    public function __construct(EvaluatorCSATFormReason $model)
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

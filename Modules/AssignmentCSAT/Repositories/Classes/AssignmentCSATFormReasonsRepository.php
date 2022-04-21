<?php

namespace Modules\AssignmentCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormReasonsRepositoryInterface;

class AssignmentCSATFormReasonsRepository extends BaseRepository implements
AssignmentCSATFormReasonsRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param AssignmentCSATFormReasons $model
     */
    public function __construct(AssignmentCSATFormReasons $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed{
        return $this->searchQuery($relations)->get($columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('parent_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('parent_id',request('parent_id'))
                        ->orWhere('id',request('parent_id'));
                })
            )
            ->when(
                is_null(request('parent_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereNull('parent_id');
                })
            )
            ->with($relations)
            ->latest();
    }
}

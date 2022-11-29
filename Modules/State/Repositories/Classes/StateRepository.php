<?php

namespace Modules\State\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\State\Entities\State;
use Modules\State\Repositories\Interfaces\StateRepositoryInterface;

class StateRepository extends BaseRepository implements
    StateRepositoryInterface
{
    public function __construct(State $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStates(
        array $columns = ['id', 'name', 'country_id']
    ): Collection
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('name', 'LIKE', '%' . request('search') . '%');
                })
            )
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

    /**
     * @return Collection
     */
    public function getAllState(): Collection
    {
        return $this->model->all();
    }

    /**
     * @param array $columns
     * @return int
     */
    public function searchStatesCount(
        array $columns = []
    ): int
    {
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('name', 'LIKE', '%' . request('search') . '%');
                })
            )
            ->count();
    }
}

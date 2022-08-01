<?php

namespace Modules\LawSikho\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\LawSikho\Repositories\Interfaces\LawSikhoRepositoryInterface;

class LawSikhoRepository extends BaseRepository implements
    LawSikhoRepositoryInterface
{

    /**
     * UserRepository constructor.
     *
     * @param CourseBatch $model
     */
    public function __construct(CourseBatch $model)
    {
        $this->model = $model;
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
    ): mixed {
        return $this->searchQuery($relations);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->where(
                    'id',
                    '=',
                    request('batch_id')
                )
            )
            ->where('status', CourseBatch::STATUS_ACTIVE)
            ->get();
    }
}

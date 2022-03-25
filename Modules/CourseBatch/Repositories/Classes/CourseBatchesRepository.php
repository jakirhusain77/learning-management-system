<?php

namespace Modules\CourseBatch\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseBatch\Repositories\Interfaces\CourseBatchesRepositoryInterface;

class CourseBatchesRepository extends BaseRepository implements
    CourseBatchesRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param CourseBatch $model
     */
    public function __construct(CourseBatch $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQuery($relations)->paginate($count, $columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->where(
                        'batch_date',
                        'like',
                        '%' . request('search') . '%'
                    );
                })
            )
            ->with($relations)
            ->latest();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchBatches(
        array $columns = ['id', 'batch_date']
    ): Collection {
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'batch_date',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->limit(10)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchBatchesWithArray(
        array $columns = ['id', 'batch_date']
    ): Collection {
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->whereIn(
                    'id',
                    request('search')
                )
            )
            ->get($columns);
    }
}

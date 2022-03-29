<?php

namespace Modules\CourseBatch\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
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
     * @param array $columns
     * @return Collection
     */
    public function searchBatches(
        array $columns = ['id', 'batch_date']
    ): Collection {
        return $this->model
            ->query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere(
                        'batch_date',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
            )
            ->limit(20)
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
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder->whereIn(
                    'id',
                    request('search')
                )
            )
            ->get($columns);
    }
}

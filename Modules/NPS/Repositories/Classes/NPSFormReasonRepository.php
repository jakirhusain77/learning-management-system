<?php

namespace Modules\NPS\Repositories\Classes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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

    /**
     * @param array $columns
     * @return Collection
     */
    public function getNPSReasonListing(
        array $columns = ['*'],
    ): Collection {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ::query()
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

    /**
     * @param array $relations
     * @return int
     */
    public function NPSReasonCount(array $relations = []): int
    {
        return $this->model
            ::query()
            ->count();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchNPSReasonsWithArray(
        array $columns = ['id', 'question', 'created_at', 'updated_at']
    ): Collection {
        return $this->model
            ::query()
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

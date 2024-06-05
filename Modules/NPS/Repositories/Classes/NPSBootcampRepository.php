<?php

namespace Modules\NPS\Repositories\Classes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\NPS\Entities\NpsBootcampData;
use Modules\NPS\Entities\NPSBootcampData as EntitiesNPSBootcampData;
use Modules\NPS\Entities\NPSFormReason;
use Modules\NPS\Repositories\Interfaces\NPSBootcampRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;

class NPSBootcampRepository extends BaseRepository implements
NPSBootcampRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param NPSFormReason $model
     */
    public function __construct(NpsBootcampData $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15,
    ): CursorPaginator
    {
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
    }

    public function searchQuery(array $relations = []): Builder
    {
        $sortOrder = request()->input('order', 'desc');

        return $this->model::query()
                ->with($relations)
                // ->latest('nps');
                ->orderBy('nps', $sortOrder);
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

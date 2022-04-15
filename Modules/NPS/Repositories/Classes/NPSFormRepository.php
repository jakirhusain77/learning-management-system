<?php

namespace Modules\NPS\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;

class NPSFormRepository extends BaseRepository implements
NPSFormRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param NPSForm $model
     */
    public function __construct(NPSForm $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function getList(
        array $columns = ['*'],
        array $relations = [],
        int $count = 3
    ): LengthAwarePaginator
    {
        return $this->model
            ->query()
            ->paginate($count);
    }
}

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
use Modules\NPS\Entities\NPSPackageData;
use Modules\NPS\Repositories\Interfaces\NPSPackageRepositoryInterface;

class NPSPackageRepository extends BaseRepository implements
NPSPackageRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param NPSFormReason $model
     */
    public function __construct(NPSPackageData $model)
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
        $sortOrder = request()->input('nps', 'desc');

        if($sortOrder == 'asc'){
            return $this->model::query()
                ->when(request()->has('search'), function ($query) {
                    $query->where('package_name', 'LIKE', '%' . request('search') . '%');
                })
                ->with($relations)
                ->orderBy('id','asc');
        } else {
            return $this->model::query()
                ->when(request()->has('search'), function ($query) {
                    $query->where('package_name', 'LIKE', '%' . request('search') . '%');
                })
                ->with($relations)
                ->latest('id');
        }
    }


    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)->count($columns);
    }


    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)
            ->where('id', '>=', $id)
            ->count($columns);
    }

     /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }


    

}

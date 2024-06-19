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
use Illuminate\Contracts\Pagination\Paginator;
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
     * @return Paginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15,
    ): Paginator
    {
        return $this->searchQuery($relations)->paginate($count, $columns, 'cursor');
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
                ->orderBy('nps','asc');
        } else {
            return $this->model::query()
                ->when(request()->has('search'), function ($query) {
                    $query->where('package_name', 'LIKE', '%' . request('search') . '%');
                })
                ->with($relations)
                ->latest('nps');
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

      /**
     * @param array $relations
     * @return mixed
     * This method will return total promoters , detractors , total students , total responses
     */

     public function calculateTotals(array $relations = []): mixed
     {
         $sortOrder = request()->input('nps', 'desc');
 
         $query = $this->model::query()
                 ->when(request()->has('search'), function ($query) {
                     $query->where('package_name', 'LIKE', '%' . request('search') . '%');
                 })
                 ->with($relations);
 
         $totals = $query->selectRaw('
                 SUM(total_students) as total_students,
                 SUM(total_responses) as total_responses,
                 SUM(promoters) as total_promoters,
                 SUM(detractors) as total_detractors
                 ')->first();
 
         return  [
                     'total_students' => $totals->total_students ?? 0,
                     'total_responses' => $totals->total_responses ?? 0,
                     'total_promoters' => $totals->total_promoters ?? 0,
                     'total_detractors' => $totals->total_detractors ?? 0,
                 ];
 
 
     }
    

}

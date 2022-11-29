<?php

namespace Modules\BookMaster\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\BookMaster\Entities\Book;
use Modules\BookMaster\Entities\BookMaster;
use Modules\BookMaster\Repositories\Interfaces\BookMasterRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;

class BookMasterRepository extends BaseRepository implements
BookMasterRepositoryInterface
{
    /**
     * BookMaster Repository constructor.
     *
     * @param BookMaster $model
     */
    public function __construct(Book $model)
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
        int   $count = 15
    ): CursorPaginator
    {
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(
                    function($query){
                        $query
                            ->where(
                                'sku',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->orWhere(
                                'name',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->orWhereRelation(
                                'courses',
                                'course_name',
                                'LIKE',
                                '%' . request('search') . '%'
                            );
                    }
                )
            )
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithTotalSearch(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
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
}

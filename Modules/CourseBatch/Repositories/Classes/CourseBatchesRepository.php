<?php

namespace Modules\CourseBatch\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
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
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'batch_date',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orWhere('id', request('search'));
                })
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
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
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchBatches(
        array $columns = ['id', 'batch_date']
    ): Collection {
        $cacheKey = 'all_batches';

        // Retrieve from cache or fetch from database if not cached
        $allBatches = Cache::rememberForever($cacheKey, function () use ($columns) {
            return $this->model
                ::query()
                ->get($columns);
            
        });

        // Filter the results based on search query
        $filteredBatches = $allBatches
            ->when(
                !is_null(request('except')) && request()->input('except') > 0,
                fn($collection) => $collection->filter(function ($course) {
                    return $course->id != request()->input('except');
                })
            )
            ->when(
                !is_null(request('search')),
                fn($collection) => $collection->filter(function ($batch) {
                    $search = request('search');
                    return stripos($batch->id, $search) !== false ||
                        stripos($batch->batch_date, $search) !== false;
                })
            );

        return $filteredBatches;
    }

    /**
     * @param array $columns
     * @return mixed
     */
    public function searchCourseBatchCount(array $columns = []): mixed
    {
        return $this->model
            ::query()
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
            ->count();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchBatchesWithArray(
        array $columns = ['id', 'batch_date']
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

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_course_batch(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_active_course_batch(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '=', CourseBatch::STATUS_ACTIVE)
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_deactive_course_batch(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '=', CourseBatch::STATUS_PENDING)
            ->count();
    }
}

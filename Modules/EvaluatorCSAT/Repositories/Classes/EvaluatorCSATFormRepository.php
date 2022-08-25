<?php

namespace Modules\EvaluatorCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormRepositoryInterface;

class EvaluatorCSATFormRepository extends BaseRepository implements
EvaluatorCSATFormRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param EvaluatorCSATForm $model
     */
    public function __construct(EvaluatorCSATForm $model)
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
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection {
        return $this->searchQuery($relations)->get($columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->WhereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'evaluator',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('evaluator_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->WhereRelation(
                            'evaluator',
                            'id',
                            'LIKE',
                            '%' . request('evaluator_id') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'result',
                    function ($query) {
                        $query->whereHas(
                            'student_assignment', 
                            function ($query) {
                                $query->whereHas('enrollment', function ($query) {
                                    $query->whereHas('batch', function($query){
                                        $query->whereIn('id', request('batch_id'));
                                    });
                                });
                            }
                        );
                    }
                   
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'result',
                    function ($query) {
                        $query->whereHas(
                            'student_assignment', 
                            function ($query) {
                                $query->whereHas('enrollment', function ($query) {
                                    $query->whereRelation(
                                        'package',
                                        'id',
                                        '=',
                                        request('package_id')
                                    );
                                });
                            }
                        );
                    }
                   
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'result',
                    function ($query) {
                        $query->whereHas(
                            'student_assignment', 
                            function ($query) {
                                $query->whereHas('enrollment', function ($query) {
                                    $query->whereHas('course', function($query){
                                        $query->whereIn('id', request('course_id'));
                                    });
                                });
                            }
                        );
                    }
                   
                )
            )
            ->when(
                !is_null(request('up_rating')) && !is_null(request('down_rating')),
                fn(Builder $builder) => $builder->whereBetween(
                    'rating',
                    [
                        request('down_rating'), 
                        request('up_rating')
                    ]
                )
            )
            ->when(
                !is_null(request('historical_date_range')),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<=',
                    date(
                        'Y-m-d',
                        strtotime(
                            '-' . request('historical_date_range') . ' day'
                        )
                    ) . ' 23:59:59'
                )
            )
            ->when(
                !is_null(request('current_date_range')),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    date(
                        'Y-m-d',
                        strtotime('-' . request('current_date_range') . ' day')
                    ),
                    date('Y-m-d')." 23:59:59"
                ])
            )
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function graphSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->searchQuery($relations)->get($columns);
    }

    /**
     * @param $student_id
     * @param $class_date_relation_id
     * Display a listing of the resource.
     * @return mixed
     */
    public function checkIfDuplicate($student_id,$result_id): mixed
    {
        return $this->model
            ::query()
                ->where('student_id', $student_id)
                ->where('result_id', $result_id)
                ->count();

    }

}

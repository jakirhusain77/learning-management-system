<?php

namespace Modules\EvaluatorCSAT\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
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
                            'student',
                            'phone',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('reasons')),
                fn(Builder $builder) => $builder->where(
                    'reason',
                    request('reasons')
                )
            )
            ->when(
                !is_null(request('rating')),
                fn(Builder $builder) => $builder->where(
                    'rating',
                    request('rating')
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

            ->when(
                !is_null(request('course_batch_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'batch_id',
                    request('course_batch_id')
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    request('course_id')
                )
            )
            ->with($relations)
            ->latest();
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
    public function checkIfDuplicate($student_id,$class_date_relation_id): mixed
    {
        return $this->model
            ::query()
                ->where('student_id', $student_id)
                ->where('class_date_relation_id', $class_date_relation_id)
                ->count();

    }

}

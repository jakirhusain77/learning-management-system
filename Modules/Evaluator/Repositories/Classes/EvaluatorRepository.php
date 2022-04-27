<?php

namespace Modules\Evaluator\Repositories\Classes;

use App\Models\User;
use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Evaluator\Entities\Evaluator;
use Modules\Evaluator\Repositories\Interfaces\EvaluatorRepositoryInterface;

class EvaluatorRepository extends BaseRepository implements
EvaluatorRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param User $model
     */
    public function __construct(User $model)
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

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function getEvaluator(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator
    {
        return $this->model
            ::with("roles")->whereHas("roles", function($q) {
                $q->where("name", "evaluator");
            })->paginate($count, $columns);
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
                        ->Where(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->OrWhere(
                            'first_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->Where(
                            'last_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('evaluator_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->Where('id', request('evaluator_id'));
                })
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'evaluator_listing', function($query){
                        $query->whereHas('student_assignment', function($query){
                            $query->whereHas('enrollment', function($query){
                                $query->whereHas('course', function($query){
                                    $query->where('id', '=', request('course_id'));
                                });
                            });
                        });
                    }
                )
            )
            ->when(
                !is_null(request('current_date_range')),
                fn(Builder $builder) => $builder->whereHas(
                    'evaluator_listing', function ($query){
                        $query->whereBetween('created_at', [
                            date(
                                'Y-m-d',
                                strtotime('-' . request('current_date_range') . ' day')
                            ),
                            date('Y-m-d')." 23:59:59"
                        ]);
                    }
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
            // ->when(
            //     !is_null(request('current_date_range')),
            //     fn(Builder $builder) => $builder->whereBetween('created_at', [
            //         date(
            //             'Y-m-d',
            //             strtotime('-' . request('current_date_range') . ' day')
            //         ),
            //         date('Y-m-d')." 23:59:59"
            //     ])
            // )
            ->with("roles")->whereHas("roles", function($q) {
                $q->where("name", "evaluator");
            })
            ->latest();
    }

}

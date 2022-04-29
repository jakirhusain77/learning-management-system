<?php

namespace Modules\Notification\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;
use Modules\Student\Entities\Student;
use Validator;

class NotificationRepository extends BaseRepository implements
NotificationRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Notification $model
     */
    public function __construct(Notification $model)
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
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allStudentWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQueryStudent($relations)->paginate(
            $count,
            $columns
        );
    }
    
    private function searchQueryStudent($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('student_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'user_notification', function($query){
                        $query->whereHas('student', function($query){
                            $query->Where(
                                'id',
                                '=',
                                request('student_id')
                            );
                        });
                    }
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'course_notification',
                    function ($query) {
                        $query->where(
                            'course_id',
                            '=',
                            request('course_id')
                        );
                    }
                   
                )
            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'batch_notification',
                    function ($query) {
                        $query->where(
                            'batch_id',
                            '=',
                            request('batch_id')
                        );
                    }
                   
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->whereHas(
                    'user_notification', function($query){
                        $query->whereHas('student', function($query){
                            $query->Where(
                                'full_name',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->OrWhere(
                                'email',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->OrWhere(
                                'phone',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->OrWhere(
                                'reg_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            );
                        });
                    }
                )
            )
            ->with($relations)
            ->latest();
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
                fn(Builder $builder) => $builder->whereHas(
                    'user_notification', function($query){
                        $query->whereHas('student', function($query){
                            $query->Where(
                                'full_name',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->OrWhere(
                                'email',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->OrWhere(
                                'phone',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->OrWhere(
                                'reg_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            );
                        });
                    }
                )
            )
            ->when(
                !is_null(request('searchssss')),
                fn(Builder $builder) => $builder->whereHas(
                    'student',
                    function ($query) {
                        $query->Where(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->OrWhere(
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->OrWhere(
                            'phone',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->OrWhere(
                            'reg_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                    }
                   
                )
            )
            ->when(
                !is_null(request('category_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->WhereRelation(
                            'category',
                            'id',
                            '=',
                            request('category_id')
                        );
                })
            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'batch_notification',
                    function ($query) {
                        $query->where(
                            'batch_id',
                            '=',
                            request('batch_id')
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
                    'course_notification',
                    function ($query) {
                        $query->where(
                            'course_id',
                            '=',
                            request('course_id')
                        );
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
            ->latest();
    }

}

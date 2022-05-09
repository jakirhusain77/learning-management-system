<?php

namespace Modules\Class\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Entities\ClassParticipants;
use Modules\Class\Repositories\Interfaces\ClassRepositoryInterface;

class ClassRepository extends BaseRepository implements
    ClassRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Classes $model
     * @param ClassOccurranceDate $model2
     */
    public function __construct(Classes $model, ClassOccurranceDate $model2, ClassParticipants $model3)
    {
        $this->model = $model;
        $this->model2 = $model2;
        $this->model3 = $model3;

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
    * @return mixed
    */
    public function allWithSearchWithOutPgination(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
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
                        ->where(
                            'class_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'classExpert',
                            'expert_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'classHost',
                            'host_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'classTopicAndType',
                            'topic',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereHas(
                            'classCourse',
                            fn(Builder $builder) => $builder->whereRelation(
                                    'course',
                                    'course_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                        );
                })
            )
            ->when(
                !is_null(request('min_date')) && !is_null(request('max_date')) ,
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    request('min_date').' 00:00:00',
                    request('max_date').' 23:59:59'
                ])
            )

            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->whereHas(
                        'classCourse',
                        function (Builder $query) {
                            $query->whereHas('classCourseBatch', function (
                                Builder $query
                            ) {
                                $query->whereHas(
                                    'batch',
                                    fn(Builder $query) => $query->where(
                                        'id',
                                        request('batch_id')
                                    )
                                );
                            });
                        }
                    )
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->WhereHas(
                    'classCourse',
                    fn(Builder $builder) => $builder->whereRelation(
                            'course',
                            'id',
                            request('course_id')
                        )
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->WhereHas(
                    'classPackage',
                    fn(Builder $builder) => $builder->whereRelation(
                            'package',
                            'id',
                            request('package_id')
                        )
                )
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('class_time')) && request('class_time') == 'F',
                fn(Builder $builder) => $builder->whereRelation(
                    'classOccurranceDate',
                    'class_start',
                    '>=',
                    date('Y-m-d H:i:s')
                )
            )
            ->when(
                !is_null(request('class_time')) && request('class_time') == 'P',
                fn(Builder $builder) => $builder->whereRelation(
                    'classOccurranceDate',
                    'class_start',
                    '<=',
                    date('Y-m-d H:i:s')
                )
            )
            ->with($relations)
            ->latest();
    }

   /**
     * @param $class_id 
     * @param $class_start 
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allClassDetailsWithSearch(
        $class_id,
        $class_start,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator{
        return $this->searchQueryClassdetails($relations,$class_id,$class_start)->paginate($count, $columns);
    }

    /**
    * @param $class_id 
    * @param $class_start 
    * @param array|string[] $columns
    * @param array $relations
    * @return mixed
    */
    public function allClassDetailsWithSearchWithOutPgination(
        $class_id,
        $class_start,
        array $columns = ['*'],
        array $relations = []
    ): mixed{
        return $this->searchQueryClassdetails($relations,$class_id,$class_start)->get($columns);
    }

    private function searchQueryClassdetails($relations,$class_id,$class_start)
    {
        return $this->model2
            ::query()
            ->where('class_id',$class_id)
            ->when(
                is_null(request('date')) ,
                fn(Builder $builder) => $builder->where(
                    'class_start',$class_start
                )
            )
            ->when(
                !is_null(request('date')) ,
                fn(Builder $builder) => $builder->where(
                    'class_start',
                    request('date')
                )
            )  
            ->when(
                !is_null(request('csat_filled_up')) ,
                fn(Builder $builder) => $builder->WhereHas(
                    'classParticipants',
                    fn(Builder $builder) => $builder->where(
                            'filled_up_csat',
                            request('csat_filled_up')
                        )
                )
            ) 
            ->when(
                !is_null(request('is_attended')) ,
                fn(Builder $builder) => $builder->WhereHas(
                    'classParticipants',
                    fn(Builder $builder) => $builder->where(
                            'is_attended',
                            request('is_attended')
                        )
                )
            ) 
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->WhereHas(
                            'classParticipants',
                            fn(Builder $builder) => $builder->whereRelation(
                                    'student',
                                    'full_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                        )
                        ->orWhereHas(
                            'classParticipants',
                            fn(Builder $builder) => $builder->whereRelation(
                                    'student',
                                    'email',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                        );
                })
            )   
            ->with($relations)
            ->latest();
    }

}

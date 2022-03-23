<?php

namespace Modules\Student\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Student\Entities\Student;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

class StudentRepository extends BaseRepository implements
    StudentRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Student $model
     */
    public function __construct(Student $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudentsWithCustomResponse(
        array $columns = ['id', 'full_name', 'email', 'phone', 'reg_code']
    ): Collection {
        return $this->model
            ->query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere(
                        'full_name',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
                    ->orWhere('reg_code', 'LIKE', '%' . request('search') . '%')
            )
            ->limit(10)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudents(
        array $columns = ['id', 'full_name']
    ): Collection {
        return $this->model
            ->query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->limit(10)
            ->get($columns);
    }
}

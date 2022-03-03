<?php

namespace Modules\Enrollment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;

class EnrollmentRepository extends BaseRepository implements
    EnrollmentRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Enrollment $model
     */
    public function __construct(Enrollment $model)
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
        return $this->model
            ->query()
            ->when(
                request('course_batch') && request('course_batch') !== '',
                fn(Builder $builder) => $builder->whereRelation(
                    'batch',
                    'batch_date',
                    '=',
                    request('course_batch')
                )
            )
            ->when(
                request('course') && request('course') !== '',
                fn(Builder $builder) => $builder->whereRelation(
                    'course',
                    'course_name',
                    '=',
                    request('course')
                )
            )
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->where(
                        'enrollment_code',
                        'like',
                        '%' . request('search') . '%'
                    )
                    ->orWhereRelation(
                        'student',
                        'full_name',
                        'LIKE',
                        request('search') . '%'
                    )
                    ->orWhereRelation(
                        'student',
                        'email',
                        'LIKE',
                        request('search') . '%'
                    )
                    ->orWhereRelation(
                        'student',
                        'phone',
                        'LIKE',
                        request('search') . '%'
                    )
                    ->orWhereRelation(
                        'package',
                        'name',
                        'LIKE',
                        request('search') . '%'
                    )
            )
            ->with($relations)
            ->latest()
            ->paginate($count, $columns);
    }
}

<?php

namespace Modules\Enrollment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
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
                request('course_batch_id') && request('course_batch_id') !== '',
                fn(Builder $builder) => $builder->whereHas('batch', function (
                    Builder $query
                ) {
                    $query->whereIn('id', request('course_batch_id'));
                })
            )
            ->when(
                request('course_id') && request('course_id') !== '',
                fn(Builder $builder) => $builder->whereHas('course', function (
                    Builder $query
                ) {
                    $query->whereIn('id', request('course_id'));
                })
            )
            ->when(
                request('package_id') && request('package_id') !== '',
                fn(Builder $builder) => $builder->whereHas('package', function (
                    Builder $query
                ) {
                    $query->whereIn('id', request('package_id'));
                })
            )
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->where('enrollment_code', 'like', request('search') . '%')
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

    /**
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection {
        return $this->model
            ->query()
            ->when(
                request('course_batch_id') && request('course_batch_id') !== '',
                fn(Builder $builder) => $builder->whereHas('batch', function (
                    Builder $query
                ) {
                    $query->whereIn('id', request('course_batch_id'));
                })
            )
            ->when(
                request('course_id') && request('course_id') !== '',
                fn(Builder $builder) => $builder->whereHas('course', function (
                    Builder $query
                ) {
                    $query->whereIn('id', request('course_id'));
                })
            )
            ->when(
                request('package_id') && request('package_id') !== '',
                fn(Builder $builder) => $builder->whereHas('package', function (
                    Builder $query
                ) {
                    $query->whereIn('id', request('package_id'));
                })
            )
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->where('enrollment_code', 'like', request('search') . '%')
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
            ->get($columns);
    }

    public function total()
    {
        return $this->model->all()->count();
    }

    public function active()
    {
        return $this->model
            ->query()
            ->where('status', Enrollment::ACTIVE)
            ->get()
            ->count();
    }

    public function deactive()
    {
        return $this->model
            ->query()
            ->where('status', Enrollment::PENDING)
            ->get()
            ->count();
    }

    /**
     * @param array $ids
     * @return int
     */
    public function activate(array $ids): int
    {
        return $this->model
            ->query()
            ->whereIn('id', $ids)
            ->update(['status' => Enrollment::ACTIVE]);
    }

    /**
     * @param $enrollment_code
     * @return Model|null
     */
    public function findByEnrollmentCode($enrollment_code): ?Model
    {
        return $this->model
            ->query()
            ->where('enrollment_code', $enrollment_code)
            ->first();
    }
}

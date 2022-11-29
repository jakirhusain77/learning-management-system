<?php

namespace Modules\JobRole\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\JobRole\Entities\JobRole;
use Modules\JobRole\Repositories\Interfaces\JobRoleRepositoryInterface;

class JobRoleRepository extends BaseRepository implements
    JobRoleRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param JobRole $model
     */
    public function __construct(JobRole $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchJobRoles(array $columns = ['id', 'title']): Collection
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere('title', 'LIKE', '%' . request('search') . '%')
            )
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return int
     */
    public function searchJobRoleCount(array $columns = []): int
    {
        return $this->model
            ->query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere('title', 'LIKE', '%' . request('search') . '%')
            )
            ->count();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchJobRolesWithArray(
        array $columns = ['id', 'title']
    ): Collection
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->whereIn(
                    'title',
                    request('search')
                )
            )
            ->get($columns);
    }
}

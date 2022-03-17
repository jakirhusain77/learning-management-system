<?php

namespace Modules\User\Repositories\RepositoryClasses;

use App\Models\User;
use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;

class UserRepository extends BaseRepository implements UserRepositoryInterface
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
        return $this->model
            ->query()
            ->with(['roles'])
            ->where('status', '!=', User::USER_DISABLED)
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->where('id', 'like', '%' . request('search') . '%')
                    ->orWhere('email', 'like', '%' . request('search') . '%')
                    ->orWhere(
                        'first_name',
                        'like',
                        '%' . request('search') . '%'
                    )
                    ->orWhere(
                        'last_name',
                        'like',
                        '%' . request('search') . '%'
                    )
            )
            ->latest()
            ->paginate($count, $columns);
    }

    public function changeStatusDisabled($id)
    {
        return $this->model
            ->query()
            ->find($id)
            ->update(['status' => User::USER_DISABLED]);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchEvaluators(
        array $columns = ['id', 'last_name', 'first_name']
    ): Collection {
        return $this->model
            ->query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere(
                        'last_name',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
                    ->orWhere(
                        'first_name',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
            )
            ->role('evaluator')
            ->limit(20)
            ->get($columns);
    }
}

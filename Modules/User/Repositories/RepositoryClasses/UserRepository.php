<?php

namespace Modules\User\Repositories\RepositoryClasses;

use App\Models\User;
use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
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
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->model
            ::query()
            ->with(['roles'])
            // ->where('status', '!=', User::USER_DISABLED)
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'first_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'last_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('job_role')),
                fn(Builder $builder) => $builder->whereRelation(
                    'job_roles',
                    fn(Builder $builder) => $builder->whereRelation(
                        'job_role',
                        fn(Builder $builder) => $builder->whereIn(
                            'title',
                            request('job_role')
                        )
                    )
                )
            )
            ->latest('id')
            ->cursorPaginate($count, $columns);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed
    {
        return $this->model
            ::query()
            ->with(['roles'])
            // ->where('status', '!=', User::USER_DISABLED)
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'first_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'last_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('job_role')),
                fn(Builder $builder) => $builder->whereRelation(
                    'job_roles',
                    fn(Builder $builder) => $builder->whereRelation(
                        'job_role',
                        fn(Builder $builder) => $builder->whereIn(
                            'title',
                            request('job_role')
                        )
                    )
                )
            )
            ->count();
    }

    /**
     * @param $id
     * @return int|bool
     */
    public function changeStatusDisabled($id): int|bool
    {
        return $this->model
            ::query()
            ->find($id)?->update(['status' => User::USER_DISABLED]);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchUsers(
        array $columns = ['id', 'last_name', 'first_name']
    ): Collection {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere(
                        'full_name',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
            )
            ->when(
                !is_null(request('type')) && request('type') === 'evaluator',
                fn(Builder $builder) => $builder->role('evaluator')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'student-coach',
                fn(Builder $builder) => $builder->role('student coach')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'writing-coach',
                fn(Builder $builder) => $builder->role('writing coach')
            )
            ->when(
                !is_null(request('type')) && request('type') === 'career-guide',
                fn(Builder $builder) => $builder->role('Career Guide/ Mentor')
            )
            ->when(
                !is_null(request('type')) && request('type') === 'mentor',
                fn(Builder $builder) => $builder->role('mentor')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'placements-team',
                fn(Builder $builder) => $builder->role('placements team')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'freelancing-team',
                fn(Builder $builder) => $builder->role('freelancing team')
            )
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchUsersCount(
        array $columns = []
    ): int {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere(
                        'full_name',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
            )
            ->when(
                !is_null(request('type')) && request('type') === 'evaluator',
                fn(Builder $builder) => $builder->role('evaluator')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'student-coach',
                fn(Builder $builder) => $builder->role('student coach')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'writing-coach',
                fn(Builder $builder) => $builder->role('writing coach')
            )
            ->when(
                !is_null(request('type')) && request('type') === 'career-guide',
                fn(Builder $builder) => $builder->role('Career Guide/ Mentor')
            )
            ->when(
                !is_null(request('type')) && request('type') === 'mentor',
                fn(Builder $builder) => $builder->role('mentor')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'placements-team',
                fn(Builder $builder) => $builder->role('placements team')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'freelancing-team',
                fn(Builder $builder) => $builder->role('freelancing team')
            )
            ->count();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchUsersWithArray(
        array $columns = ['id', 'first_name', 'last_name']
    ): Collection {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->whereIn(
                    'id',
                    request('search')
                )
            )
            ->when(
                !is_null(request('type')) && request('type') === 'evaluator',
                fn(Builder $builder) => $builder->role('evaluator')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'student-coach',
                fn(Builder $builder) => $builder->role('student coach')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'writing-coach',
                fn(Builder $builder) => $builder->role('writing coach')
            )
            ->when(
                !is_null(request('type')) && request('type') === 'career-guide',
                fn(Builder $builder) => $builder->role('career guide')
            )
            ->when(
                !is_null(request('type')) && request('type') === 'mentor',
                fn(Builder $builder) => $builder->role('mentor')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'placements-team',
                fn(Builder $builder) => $builder->role('placements team')
            )
            ->when(
                !is_null(request('type')) &&
                    request('type') === 'freelancing-team',
                fn(Builder $builder) => $builder->role('freelancing team')
            )
            ->get($columns);
    }

    /**
     * @param array $array
     * @param array $columns
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function allUsersWithAnArray(
        array $array,
        array $columns
    ): \Illuminate\Database\Eloquent\Collection {
        return $this->model
            ::query()
            ->whereIn('id', $array)
            ->get($columns);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function totalUser(array $relations = []): mixed
    {
        // return $this->allWithSearch()
        //     ->where('status', '!=', StudentAssignment::STATUS_DEACTIVE)
        //     ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function activeUser(array $relations = []): mixed
    {
        return $this->model
            ::query()
            ->where('status', User::USER_APPROVED)
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'first_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'last_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('job_role')),
                fn(Builder $builder) => $builder->whereRelation(
                    'job_roles',
                    fn(Builder $builder) => $builder->whereRelation(
                        'job_role',
                        fn(Builder $builder) => $builder->whereIn(
                            'title',
                            request('job_role')
                        )
                    )
                )
            )
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function deactiveUser(array $relations = []): mixed
    {
        return $this->model
            ::query()
            ->where('status', User::USER_DISABLED)
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'title',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'first_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'last_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('job_role')),
                fn(Builder $builder) => $builder->whereRelation(
                    'job_roles',
                    fn(Builder $builder) => $builder->whereRelation(
                        'job_role',
                        fn(Builder $builder) => $builder->whereIn(
                            'title',
                            request('job_role')
                        )
                    )
                )
            )
            ->count();
    }
}

<?php

namespace Modules\User\Repositories\RepositoryClasses;

use App\Models\User;
use App\Repositories\RepositoryClasses\BaseRepository;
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
     * @param $search
     * @param array|string[] $columns
     * @param int $rows
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator|mixed
     */
    public function allWithSearch(
        $search,
        array $columns = ['*'],
        int $rows = 15
    ) {
        if ($search !== '') {
            return $this->model
                ->query()
                ->with(['roles'])
                ->where('status', '!=', 'D')
                ->where('username', 'like', '%' . $search . '%')
                ->orwhere('id', 'like', '%' . $search . '%')
                ->orwhere('email', 'like', '%' . $search . '%')
                ->orwhere('name', 'like', '%' . $search . '%')
                ->latest()
                ->paginate(15, $columns);
        }

        return $this->model
            ->query()
            ->with(['roles'])
            ->where('status', '!=', 'D')
            ->latest()
            ->paginate($rows, $columns);
    }

    public function changeStatusDisabled($id)
    {
        return $this->model
            ->query()
            ->find($id)
            ->update(['status' => User::USER_DISABLED]);
    }
}

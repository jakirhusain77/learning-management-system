<?php

namespace Modules\User\Repositories\RepositoryClasses;

use App\Repositories\RepositoryClasses\BaseRepository;
use App\Models\UserEmail;
use Modules\User\Repositories\Interfaces\UserEmailRepositoryInterface;

class UserEmailRepository extends BaseRepository implements
    UserEmailRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param UserEmail $model
     */
    public function __construct(UserEmail $model)
    {
        parent::__construct($model);
    }

    /**
     * @param $id
     * @return mixed
     */
    public function deleteUserEmailMapping($id): mixed
    {
        return $this->model
            ::query()
            ->where('user_id', $id)
            ->delete();
    }
}

<?php

namespace Modules\User\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface UserEmailRepositoryInterface
{
    /**
     * @param $id
     * @return mixed
     */
    public function deleteUserEmailMapping($id): mixed;
}
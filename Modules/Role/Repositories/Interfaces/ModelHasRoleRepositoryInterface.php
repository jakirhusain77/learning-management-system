<?php

namespace Modules\Role\Repositories\Interfaces;

interface ModelHasRoleRepositoryInterface
{
    /**
     * @param int $currentId
     * @param int $newId
     * @return int
     */
    public function updateTheRolesToNew(int $currentId, int $newId): int;
}

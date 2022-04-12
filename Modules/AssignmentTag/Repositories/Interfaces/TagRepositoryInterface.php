<?php

namespace Modules\AssignmentTag\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface TagRepositoryInterface
{
    /**
     * @param array $columns
     * @return Collection
     */
    public function searchTags(array $columns = ['id', 'name']): Collection;
}

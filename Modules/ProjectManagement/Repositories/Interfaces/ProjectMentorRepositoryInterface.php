<?php

namespace Modules\ProjectManagement\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface ProjectMentorRepositoryInterface
{
    /**
     * @param $id
     * @return mixed
     */
    public function deleteAllRecordsWithSpecificProjectID($id): mixed;
}

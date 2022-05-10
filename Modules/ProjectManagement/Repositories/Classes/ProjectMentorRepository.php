<?php

namespace Modules\ProjectManagement\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\ProjectManagement\Entities\ProjectMentor;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectMentorRepositoryInterface;

class ProjectMentorRepository extends BaseRepository implements
    ProjectMentorRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param ProjectMentor $model
     */
    public function __construct(ProjectMentor $model)
    {
        parent::__construct($model);
    }
}

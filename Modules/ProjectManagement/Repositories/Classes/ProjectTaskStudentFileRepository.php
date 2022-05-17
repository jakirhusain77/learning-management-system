<?php

namespace Modules\ProjectManagement\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\ProjectManagement\Entities\ProjectTaskStudentFiles;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectTaskStudentFilesRepositoryInterface;

class ProjectTaskStudentFileRepository extends BaseRepository implements
    ProjectTaskStudentFilesRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param ProjectTaskStudentFiles $model
     */
    public function __construct(ProjectTaskStudentFiles $model)
    {
        parent::__construct($model);
    }
}

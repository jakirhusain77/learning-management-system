<?php

namespace Modules\Student\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Student\Entities\StudentInternalNotes;
use Modules\Student\Repositories\Interfaces\StudentInternalNotesRepositoryInterface;

class StudentInternalNotesRepository extends BaseRepository implements
    StudentInternalNotesRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param StudentInternalNotes $model
     */
    public function __construct(StudentInternalNotes $model)
    {
        parent::__construct($model);
    }

    /**
     * @param $id
     * @return mixed
     */
    public function getInternalNotes($id): mixed
    {
        return $this->model
            ::query()
            ->where('student_id', $id)
            ->get();
    }
}

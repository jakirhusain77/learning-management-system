<?php

namespace Modules\StudentProfile\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Student\Entities\Student;
use Modules\StudentProfile\Repositories\Interfaces\StudentProfileRepositoryInterface;

class StudentProfileRepository extends BaseRepository implements StudentProfileRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Student $model
     */
    public function __construct(Student $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function getStudentData(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->model
            ::query()
            ->where('id', auth('student')->user()->id)
            ->get();
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function getProfile(
        array $columns = ['full_name', 'reg_code', 'status', 'email', 'phone', 'id'],
        array $relations = []
    ): mixed {
        return $this->model
            ::query()
            ->where('id', auth('student')->user()->id)
            ->get($columns);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function personal_info(
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        return $this->model
            ::query()
            ->where('id', auth('student')->user()->id)
            ->first($columns);
    }
}

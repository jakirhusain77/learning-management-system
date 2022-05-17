<?php

namespace Modules\StudentClasses\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\StudentClasses\Repositories\Interfaces\StudentClassesRepositoryInterface;

class StudentClassesRepository extends BaseRepository implements
StudentClassesRepositoryInterface
{
    private Classes $classModel;
    private ClassOccurranceDate $classOccurrenceDateModel;
    
    public function __construct(ClassOccurranceDate $classOccurrenceDateModel, Classes $classModel) {
           $this->classOccurrenceDateModel = $classOccurrenceDateModel;
           $this->classModel = $classModel;
        }
    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @param $data
     * @return LengthAwarePaginator
     */
    public function getAllClass(
        $student_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
       return $this->classOccurrenceDateModel::query()
            ->whereRelation(
                'classParticipants',
                    fn(Builder $builder) => $builder->where(
                        'student_id',
                        $student_id
                )
            )
            ->whereRelation(
                'classes',
                    fn(Builder $builder) => $builder->where(
                        'status',
                        Classes::ONN
                )
            )
            ->paginate($count,$columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @param $student_id
     * @param $course_id
     * @return LengthAwarePaginator
     */
    public function getAllClassByCourse(
        $student_id,
        $course_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator{
        return $this->classOccurrenceDateModel::query()
            ->whereRelation(
                'classParticipants',
                    fn(Builder $builder) => $builder->where(
                        'student_id',
                        $student_id
                )
            )
            ->whereRelation(
                'classes',
                    fn(Builder $builder) => $builder->whereRelation(
                        'classCourse',
                        'course_id',
                        $course_id
                )
            )
            ->whereRelation(
                'classes',
                    fn(Builder $builder) => $builder->where(
                        'status',
                        Classes::ONN
                )
            )
            ->paginate($count,$columns);
    }

     /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @param $student_id
     * @param $date
     * @return LengthAwarePaginator
     */
    public function getAllClassByDate(
        $student_id,
        $date,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator{
        return $this->classOccurrenceDateModel::query()
            ->whereRelation(
                'classParticipants',
                    fn(Builder $builder) => $builder->where(
                        'student_id',
                        $student_id
                )
            )
            ->whereBetween(
                'class_start',
                [$date." 00:00:00", $date." 23:59:59"]
            )
            ->whereRelation(
                'classes',
                    fn(Builder $builder) => $builder->where(
                        'status',
                        Classes::ONN
                )
            )
            ->paginate($count,$columns);
    }
}

<?php

namespace Modules\StudentUniversity\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\StudentUniversity\Repositories\Interfaces\StudentUniversityRepositoryInterface;

class StudentUniversityRepository extends BaseRepository implements
    StudentUniversityRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param EnrollmentQuestionAnswer $model
     */
    public function __construct(EnrollmentQuestionAnswer $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudentUniversity(
        array $columns = [
            'id',
            'user_type',
            'student_id',
            'question_id',
            'answer',
            'is_other'
        ]
    ): Collection
    {
        return $this->model
            ::query()
            ->WhereRelation(
                'question',
                'question',
                'LIKE',
                '%Name of college/university where you obtained a degree from%'
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->where(
                        'answer',
                        'LIKE',
                        '%' . request('search') . '%'
                    );
                })
            )
            ->when(
                !is_null(request('count')),
                fn(Builder $builder) => $builder->limit(request('count'))
            )
            ->get($columns);
    }

    /**
     * @return Collection
     */
    public function getAllStudentUniversity(): Collection
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('answer', 'LIKE', '%' . request('search') . '%');
                })
            )
            ->select('answer')
            ->distinct('answer')
            ->WhereRelation(
                'question',
                'question',
                'LIKE',
                '%Name of college/university where you obtained a degree from%'
            )
            ->offset($offset)
            ->limit($limit)
            ->get();
    }

    /**
     * @param array $relations
     * @return int
     */
    public function searchUniversityCount(array $relations = []): int
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('answer', 'LIKE', '%' . request('search') . '%');
                })
            )
            ->select('answer')
            ->distinct('answer')
            ->WhereRelation(
                'question',
                'question',
                'LIKE',
                '%Name of college/university where you obtained a degree from%'
            )
            ->count();
    }
}

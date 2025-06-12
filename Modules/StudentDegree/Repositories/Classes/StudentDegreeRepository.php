<?php

namespace Modules\StudentDegree\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\StudentDegree\Repositories\Interfaces\StudentDegreeRepositoryInterface;

class StudentDegreeRepository extends BaseRepository implements
    StudentDegreeRepositoryInterface
{
    private const DEGREE_QUESTION = 'What are the educational degrees and diplomas that you hold?';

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
    public function searchStudentDegree(
        array $columns = ['id', 'user_type', 'student_id', 'question_id', 'answer', 'is_other']
    ): Collection
    {
        return $this->model
            ->query()
            ->WhereRelation(
                'question',
                'question',
                'LIKE',
                '%' . self::DEGREE_QUESTION . '%'
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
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
    public function getAllStudentDegree(): Collection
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
                '%' . self::DEGREE_QUESTION . '%'
            )
            ->offset($offset)
            ->limit($limit)
            ->get();
    }

    /**
     * @param array $relations
     * @return int
     */
    public function searchDegreeCount(array $relations = []): int
    {
        $searchTerm = request('search');

        $query = $this->model::query()
            ->select('answer')
            ->distinct()
            ->whereHas('question', function($q) {
                $q->where('question', 'LIKE', '%' . self::DEGREE_QUESTION . '%');
            });

        if (!is_null($searchTerm)) {
            $query->where('answer', 'LIKE', '%' . $searchTerm . '%');
        }

        if (!empty($relations)) {
            $query->with($relations);
        }

        return $query->count();
    }
}

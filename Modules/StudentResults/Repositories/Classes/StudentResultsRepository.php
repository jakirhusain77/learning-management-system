<?php

namespace Modules\StudentResults\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Result\Entities\Result;
use Modules\StudentResults\Repositories\Interfaces\StudentResultsRepositoryInterface;

class StudentResultsRepository extends BaseRepository implements
    StudentResultsRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Result $model
     */
    public function __construct(Result $model)
    {
        parent::__construct($model);
    }

    /**
     * @param $student_id
     * @param $course_id
     * @param $batch_id
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        $student_id,
        $course_id,
        $batch_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQuery(
            $relations,
            $student_id,
            $course_id,
            $batch_id
        )->paginate($count, $columns);
    }

    private function searchQuery($relations, $student_id, $course_id, $batch_id)
    {
        return $this->model
            ::query()
            ->where('status', Result::ACTIVE)
            ->where('is_email_sent', Result::ACTIVE)
            ->where('is_review_done', Result::ACTIVE)
            ->where('student_id', $student_id)
            ->whereHas('student_assignment', function ($query) use (
                $course_id
            ) {
                $query->whereHas('enrollment', function ($query) use (
                    $course_id
                ) {
                    $query->whereRelation('course', 'id', '=', $course_id);
                });
            })
            ->whereHas('student_assignment', function ($query) use (
                $batch_id
            ) {
                $query->whereHas('enrollment', function ($query) use (
                    $batch_id
                ) {
                    $query->whereRelation('batch', 'id', '=', $batch_id);
                });
            })
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'id',
                            request('search')
                        );
                })
            )
            ->with($relations)
            ->latest();
    }
}

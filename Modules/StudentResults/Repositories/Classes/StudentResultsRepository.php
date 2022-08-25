<?php

namespace Modules\StudentResults\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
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
     * @return CursorPaginator
     */
    public function allWithSearch(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator
    {
        return $this->searchQuery(
            $relations,
            $enrollment_id
        )->cursorPaginate($count, $columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations, $enrollment_id)->count($columns);
    }
       
    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        $enrollment_id,
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations, $enrollment_id)
            ->where('id', '>=', $id)
            ->count($columns);
    }
    
    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        $enrollment_id,
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations, $enrollment_id)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    private function searchQuery($relations, $enrollment_id)
    {
        return $this->model
            ::query()
            // ->where('status', Result::ACTIVE)
            // ->where('is_email_sent', Result::ACTIVE)
            // ->where('is_review_done', Result::ACTIVE)
            ->where('latest', Result::ACTIVE)
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->where('status', '!=', Result::RESUBMIT);
                    $query->where('status', '!=', Result::DEACTIVE);
                    $query->where('status', '!=', Result::PENDING);
                    $query->where('is_email_sent', Result::EMAIL_SENT);
                    $query->where('is_review_done', Result::REVIEW_DONE);
                });
                $query->orWhere(function ($query) {
                    $query->where('status', '!=', Result::DEACTIVE);
                    $query->where('plagiarism_result', '>=', 40);
                });
            })
            ->whereRelation(
                'student_assignment',
                function ($query) use ($enrollment_id) {
                    $query->whereRelation(
                        'enrollment',
                        'id',
                        $enrollment_id
                    );
                }
            )
            // ->when(
            //     !is_null(request('search')),
            //     fn(Builder $builder) => $builder->where(function ($query) {
            //         $query
            //             ->where(
            //                 'id',
            //                 request('search')
            //             );
            //     })
            // )
            ->with($relations)
            ->latest('id');
    }
}

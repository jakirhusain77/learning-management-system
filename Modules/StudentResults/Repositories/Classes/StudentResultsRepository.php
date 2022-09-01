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
     * @param $enrollment_id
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
    ): CursorPaginator {
        return $this->searchQuery($relations, $enrollment_id)->cursorPaginate(
            $count,
            $columns
        );
    }

    /**
     * @param $enrollment_id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        $enrollment_id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations, $enrollment_id)->count($columns);
    }

    /**
     * @param $enrollment_id
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        $enrollment_id,
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations, $enrollment_id)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param $enrollment_id
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        $enrollment_id,
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations, $enrollment_id)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    private function searchQuery($relations, $enrollment_id)
    {
        return $this->model
            ::query()
            ->where(function ($query) {
                $query
                    ->where('latest', Result::ACTIVE)
                    ->where('is_review_done', Result::REVIEW_DONE);
            })
            ->whereRelation('student_assignment', function ($query) use (
                $enrollment_id
            ) {
                $query->whereRelation('enrollment', 'id', $enrollment_id);
            })
            ->with($relations)
            ->latest('id');
    }
}

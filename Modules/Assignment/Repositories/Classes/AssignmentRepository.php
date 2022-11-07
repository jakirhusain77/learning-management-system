<?php

namespace Modules\Assignment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Assignment\Entities\Assignment;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\Result\Entities\Result;
use Modules\StudentAssignment\Entities\StudentAssignment;

class AssignmentRepository extends BaseRepository implements
    AssignmentRepositoryInterface
{
    /**
     * Assignment Repository constructor.
     *
     * @param Assignment $model
     */
    public function __construct(Assignment $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQuery()->cursorPaginate($count, $columns);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed
    {
        return $this->searchQuery()->count();
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int {
        return count($this->searchQuery()->get($columns));
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return count(
            $this->searchQuery()
                ->where('id', '>=', $id)
                ->get($columns)
        );
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return count(
            $this->searchQuery()
                ->where('id', '<=', $id)
                ->get($columns)
        );
    }

    private function searchQuery()
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereRelation(
                            'topic',
                            'title',
                            'LIKE',
                            '%' . '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'assignment_code',
                            'LIKE',
                            '%' . '%' . request('search') . '%'
                        );
                })
            )
            ->where('course_id', request('course_id'))
            ->groupBy('topic_id')
            ->latest('id');
    }

    /**
     * @param array $ids
     * @return int
     */
    public function deactivateMultiple(array $ids): int
    {
        return $this->model
            ::query()
            ->whereIn('id', $ids)
            ->update(['status' => Assignment::STATUS_DEACTIVE]);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_assignment(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->get([
            'id',
            'course_id',
            'topic_id'
        ]);
    }
}

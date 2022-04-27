<?php

namespace Modules\Assignment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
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
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQuery()->paginate($count, $columns);
    }

    private function searchQuery()
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->where(
                    'course_id',
                    request('course_id')
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder
                    ->whereRelation(
                        'topic',
                        'title',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
                    ->orWhere(
                        'assignment_code',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
            )
            ->latest();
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
    public function allWithSearchSubmittedCount(
        array $relations = []
    ): mixed {
        return $this->searchQuery()
            ->whereRelation(
                'studentAssignments',
                'status',
                StudentAssignment::STATUS_SUBMITTED
                )
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchCreatedCount(
        array $relations = []
    ): mixed {
        return $this->searchQuery()
            ->whereRelation(
                'studentAssignments',
                'status',
                '!=',
                StudentAssignment::STATUS_DEACTIVE
                )
            ->count();
    }
}

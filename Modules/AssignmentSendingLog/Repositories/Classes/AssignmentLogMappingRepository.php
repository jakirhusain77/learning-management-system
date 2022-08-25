<?php

namespace Modules\AssignmentSendingLog\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\AssignmentSendingLog\Repositories\Interfaces\AssignmentLogMappingRepositoryInterface;

class AssignmentLogMappingRepository extends BaseRepository implements
AssignmentLogMappingRepositoryInterface
{
    /**
     * Assignment Repository constructor.
     *
     * @param AssignmentLogMapping $model
     */
    public function __construct(AssignmentLogMapping $model)
    {
        parent::__construct($model);
    }
        /** 
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @param int $assignment_log_id
     * @return CursorPaginator
     */
    public function getStudentList(
        $assignment_log_id,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQueryNew($relations,$assignment_log_id)->cursorPaginate($count, $columns);

    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        $assingment_log_id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQueryNew($relations, $assingment_log_id)->count($columns);
    }
       
    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        $assingment_log_id,
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQueryNew($relations, $assingment_log_id)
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
        $assingment_log_id,
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQueryNew($relations, $assingment_log_id)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param int $assignment_log_id
     * @param array $relations
     * @return mixed
     */
    public function getStudentListTotal($assignment_log_id, array $relations = []): mixed
    {
        return $this->searchQueryNew($relations,$assignment_log_id)->count();
    }


     /** 
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @param int $assignment_log_id
     * @return mixed
     */
    public function getSuccessfulStudentCount(
        $assignment_log_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed{
        return $this->searchQueryNew($relations,$assignment_log_id)
        ->where('sent_status','LIKE','Sent')
        ->count();
    }

     /** 
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @param int $assignment_log_id
     * @return mixed
     */
    public function getUnsuccessfulStudentCount(
        $assignment_log_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed{
        return $this->searchQueryNew($relations,$assignment_log_id)
        ->where('sent_status','LIKE','Not Sent')
        ->count();
    }

    private function searchQueryNew($relations,$id)
    {
        
        return $this->model
            ::query()
            ->where(
                'assignment_log_id',
                $id
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'student_name',
                            'LIKE',
                            '%'.request('search').'%'

                        )
                        ->orWhere(
                            'sent_status',
                            'LIKE',
                            request('search')

                        )
                        ->orWhere(
                            'student_email',
                            'LIKE',
                            "'%".request('search')."%'"

                        );
                })
            )
            ->with($relations)
            ->latest('id');
    }
   
}

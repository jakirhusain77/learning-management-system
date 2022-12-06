<?php

namespace Modules\PerformanceCoach\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Modules\Enrollment\Entities\Enrollment;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\PerformanceCoach\Repositories\Interfaces\PerformanceCoachCallRepositoryInterface;
use Modules\Student\Entities\Student;

class PerformanceCoachCallRepository extends BaseRepository implements
    PerformanceCoachCallRepositoryInterface
{
    /**
     * PerformanceCoachCallScheduleRepository constructor.
     *
     * @param PerformanceCoachCallSchedule $model
     */
    public function __construct(PerformanceCoachCallSchedule $model)
    {
        parent::__construct($model);
    }

    /**
     * @param int $performanceCoachId
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearchForDetails(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQueryForDetails(
            $relations,
        )->cursorPaginate($count, $columns);
    }

    private function searchQueryForDetails($relations)
    {
        return PerformanceCoachStudents
            ::query()
            // ->where('status', '=', Student::ACTIVE)
            // ->whereRelation(
            //     'performanceCoach',
            //     'performance_coach_id',
            //     '=',
            //     $performanceCoachId
            // )
            ->whereRelation(
                'student',
                'status',
                '=',
                Student::ACTIVE
            )
            ->when(
                !is_null(request('allocationType')) &&
                    request('allocationType') === 'currentAllocation',
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereRelation(
                            'performanceCoach',
                            'first_batch_starting_date',
                            '<=',
                            today()->format('Y-m-d')
                        )
                        ->whereRelation(
                            'performanceCoach',
                            'longest_batch_end_date',
                            '>=',
                            today()->format('Y-m-d')
                        );
                })
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'phone',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with($relations)
            ->latest('id');
    }
}

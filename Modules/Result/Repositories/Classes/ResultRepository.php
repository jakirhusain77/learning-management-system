<?php

namespace Modules\Result\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\Result\Entities\Result;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;

class ResultRepository extends BaseRepository implements
    ResultRepositoryInterface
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
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQuery()
            ->with($relations)
            ->latest()
            ->paginate($count, $columns);
    }

    protected function searchQuery()
    {
        return $this->model
            ::query()
            ->where('status', Result::ACTIVE)
            ->when(
                !is_null(request('evaluator')),
                fn(Builder $builder) => $builder->where(
                    'evaluator_id',
                    request('evaluator')
                )
            )
            ->when(
                request('student'),
                fn(Builder $builder) => $builder->where(
                    'student_id',
                    '=',
                    request('student')
                )
            )
            ->when(
                request('course_id') && request('course_id') !== '',
                fn(Builder $builder) => $builder->whereHas(
                    'student_assignment',
                    function ($query) {
                        $query->whereHas('enrollment', function ($query) {
                            $query->whereRelation(
                                'course',
                                'id',
                                '=',
                                request('course_id')
                            );
                        });
                    }
                )
            )
            ->when(
                request('batch_id') && request('batch_id') !== '',
                fn(Builder $builder) => $builder->whereHas(
                    'student_assignment',
                    function ($query) {
                        $query->whereHas('enrollment', function ($query) {
                            $query->whereRelation(
                                'batch',
                                'id',
                                '=',
                                request('batch_id')
                            );
                        });
                    }
                )
            )
            ->when(
                request('student') && request('student') !== '',
                fn(Builder $builder) => $builder->whereRelation(
                    'student',
                    'id',
                    '=',
                    request('student')
                )
            )
            ->when(!is_null(request('submitted_date_from')), function (
                Builder $builder
            ) {
                $submittedDateFrom = Carbon::make(
                    request('submitted_date_from')
                )?->subDay()->format('Y-m-d');
                if (!is_null(request('submitted_date_to'))) {
                    $submittedDateTo = Carbon::make(
                        request('submitted_date_to')
                    )?->addDay()->format('Y-m-d');
                    return $builder->whereBetween('submitted_date', [
                        $submittedDateFrom,
                        $submittedDateTo
                    ]);
                }

                return $builder->where(
                    'submitted_date',
                    '>',
                    $submittedDateFrom
                );
            })
            ->when(
                !is_null(request('submitted_date_to')) &&
                    !request('submitted_date_from'),
                fn(Builder $builder) => $builder->where(
                    'submitted_date',
                    '<',
                    Carbon::make(request('submitted_date_to'))
                        ?->addDay()->format('Y-m-d')
                )
            )
            ->when(!is_null(request('evaluation_date_from')), function (
                Builder $builder
            ) {
                $submittedDateFrom = Carbon::make(
                    request('evaluation_date_from')
                )?->subDay()->format('Y-m-d');
                if (!is_null(request('evaluation_date_to'))) {
                    $submittedDateTo = Carbon::make(
                        request('evaluation_date_to')
                    )?->addDay()->format('Y-m-d');
                    return $builder->whereBetween('evaluation_date', [
                        $submittedDateFrom,
                        $submittedDateTo
                    ]);
                }

                return $builder->where(
                    'evaluation_date',
                    '>',
                    $submittedDateFrom
                );
            })
            ->when(
                !is_null(request('evaluation_date_to')) &&
                    !request('evaluation_date_from'),
                fn(Builder $builder) => $builder->where(
                    'evaluation_date',
                    '<',
                    Carbon::make(request('evaluation_date_to'))
                        ?->addDays()->format('Y-m-d')
                )
            )
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->whereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            request('search') . '%'
                        );
                })
            );
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection {
        return $this->searchQuery()
            ->with($relations)
            ->latest()
            ->get($columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param $evaluator_id
     * @return mixed
     */
    public function getEvaluatorPendingAssignment(
        $evaluator_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        $today = date('Y-m-d', time());
        $duedate = date('Y-m-d', strtotime($today . ' - 7 days'));

        return $this->model
            ::query()
            ->where('status', Result::ACTIVE)
            ->where('evaluator_id', $evaluator_id)
            ->where('is_review_done', 0)
            ->whereBetween('submitted_date', [$duedate, $today])
            ->count();
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param $evaluator_id
     * @return mixed
     */
    public function getEvaluatorTotalAssignment(
        $evaluator_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed{
        return $this->model
            ::query()
            ->where('status', Result::ACTIVE)
            ->where('evaluator_id', $evaluator_id)
            ->count();
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param $evaluator_id
     * @return mixed
     */
    public function getEvaluatorBacklogAssignment(
        $evaluator_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed {
        $today = date('Y-m-d', time());
        $duedate = date('Y-m-d', strtotime($today . ' - 7 days'));

        return $this->model
            ::query()
            ->where('status', Result::ACTIVE)
            ->where('evaluator_id', $evaluator_id)
            ->where('is_review_done', 0)
            ->where('submitted_date', '<', $duedate)
            ->count();
    }

    /**
     * @param $formar_evaluator_id
     * @param $new_evaluator_id
     * @return mixed
     */
    public function assignEvaluatorSingle($formar_evaluator_id , $new_evaluator_id): mixed
    {
        return $this->model
            ::query()
            ->where('evaluator_id', $formar_evaluator_id)
            ->where('is_review_done', 0)
            ->update([
                'evaluator_id' => $new_evaluator_id,
            ]);

    }
}

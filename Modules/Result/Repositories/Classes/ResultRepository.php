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
        return $this->model
            ->query()
            ->when(
                request('evaluator_id') && request('evaluator_id') !== '',
                fn(Builder $builder) => $builder->whereRelation(
                    'evaluator',
                    'id',
                    '=',
                    request('evaluator_id')
                )
            )
            ->when(
                request('student_id') && request('student_id') !== '',
                fn(Builder $builder) => $builder->whereRelation(
                    'student',
                    'id',
                    '=',
                    request('student_id')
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
            ->when(
                request('submitted_date_from') &&
                    request('submitted_date_from') !== '',
                function (Builder $builder) {
                    $submittedDateFrom = Carbon::make(
                        request('submitted_date_from')
                    );
                    if (
                        request('submitted_date_to') &&
                        request('submitted_date_to') !== ''
                    ) {
                        $submittedDateTo = Carbon::make(
                            request('submitted_date_to')
                        );
                        return $builder->whereBetween('submitted_date', [
                            $submittedDateFrom,
                            $submittedDateTo?->addDays()
                        ]);
                    }

                    return $builder->where(
                        'submitted_date',
                        '>',
                        $submittedDateFrom
                    );
                }
            )
            ->when(
                request('submitted_date_to') &&
                    request('submitted_date_to') !== '' &&
                    !request('submitted_date_from'),
                fn(Builder $builder) => $builder->where(
                    'submitted_date',
                    '<',
                    Carbon::make(request('submitted_date_to'))->addDays()
                )
            )
            ->when(
                request('evaluation_date_from') &&
                    request('evaluation_date_from') !== '',
                function (Builder $builder) {
                    $submittedDateFrom = Carbon::make(
                        request('evaluation_date_from')
                    );
                    if (
                        request('evaluation_date_to') &&
                        request('evaluation_date_to') !== ''
                    ) {
                        $submittedDateTo = Carbon::make(
                            request('evaluation_date_to')
                        );
                        return $builder->whereBetween('evaluation_date', [
                            $submittedDateFrom,
                            $submittedDateTo?->addDays()
                        ]);
                    }

                    return $builder->where(
                        'evaluation_date',
                        '>',
                        $submittedDateFrom
                    );
                }
            )
            ->when(
                request('evaluation_date_to') &&
                    request('evaluation_date_to') !== '' &&
                    !request('evaluation_date_from'),
                fn(Builder $builder) => $builder->where(
                    'evaluation_date',
                    '<',
                    Carbon::make(request('evaluation_date_to'))->addDays()
                )
            )
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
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
                    )
            )
            ->with($relations)
            ->latest()
            ->paginate($count, $columns);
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
        return $this->model
            ->query()
            ->when(
                request('evaluator_id') && request('evaluator_id') !== '',
                fn(Builder $builder) => $builder->whereRelation(
                    'evaluator',
                    'id',
                    '=',
                    request('evaluator_id')
                )
            )
            ->when(
                request('student_id') && request('student_id') !== '',
                fn(Builder $builder) => $builder->whereRelation(
                    'student',
                    'id',
                    '=',
                    request('student_id')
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
            ->when(
                request('submitted_date_from') &&
                    request('submitted_date_from') !== '',
                function (Builder $builder) {
                    $submittedDateFrom = Carbon::make(
                        request('submitted_date_from')
                    );
                    if (
                        request('submitted_date_to') &&
                        request('submitted_date_to') !== ''
                    ) {
                        $submittedDateTo = Carbon::make(
                            request('submitted_date_to')
                        );
                        return $builder->whereBetween('submitted_date', [
                            $submittedDateFrom,
                            $submittedDateTo?->addDays()
                        ]);
                    }

                    return $builder->where(
                        'submitted_date',
                        '>',
                        $submittedDateFrom
                    );
                }
            )
            ->when(
                request('submitted_date_to') &&
                    request('submitted_date_to') !== '' &&
                    !request('submitted_date_from'),
                fn(Builder $builder) => $builder->where(
                    'submitted_date',
                    '<',
                    Carbon::make(request('submitted_date_to'))->addDays()
                )
            )
            ->when(
                request('evaluation_date_from') &&
                    request('evaluation_date_from') !== '',
                function (Builder $builder) {
                    $submittedDateFrom = Carbon::make(
                        request('evaluation_date_from')
                    );
                    if (
                        request('evaluation_date_to') &&
                        request('evaluation_date_to') !== ''
                    ) {
                        $submittedDateTo = Carbon::make(
                            request('evaluation_date_to')
                        );
                        return $builder->whereBetween('evaluation_date', [
                            $submittedDateFrom,
                            $submittedDateTo?->addDays()
                        ]);
                    }

                    return $builder->where(
                        'evaluation_date',
                        '>',
                        $submittedDateFrom
                    );
                }
            )
            ->when(
                request('evaluation_date_to') &&
                    request('evaluation_date_to') !== '' &&
                    !request('evaluation_date_from'),
                fn(Builder $builder) => $builder->where(
                    'evaluation_date',
                    '<',
                    Carbon::make(request('evaluation_date_to'))->addDays()
                )
            )
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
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
                    )
            )
            ->with($relations)
            ->latest()
            ->get($columns);
    }
}

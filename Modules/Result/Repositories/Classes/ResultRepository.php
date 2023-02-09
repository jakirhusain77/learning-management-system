<?php

namespace Modules\Result\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Modules\Assignment\Entities\Assignment;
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
        return $this->searchQuery($relations)->paginate(
            $count,
            $columns,
            'cursor'
        );
    }

    protected function searchQuery($relations)
    {
        $isEvaluator = auth()->user()->getRoleNames()->first() ?? null;
        return $this->model
            ::query()
            ->selectRaw(
                '*, if(`results`.`status` != 5 and `results`.`evaluation_date` is null and `results`.`evaluation_due_date` < curdate(),to_days(curdate()) - to_days(`results`.`evaluation_due_date`),0) AS `backlog_days`'
            )
            ->where('latest', Result::ACTIVE)
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->where('status', '!=', Result::RESUBMIT);
                    $query->where('status', '!=', Result::DEACTIVE);
                });
            })
            ->when(
                !is_null($isEvaluator) && $isEvaluator === "evaluator",
                fn(Builder $builder) => $builder->where(
                    'evaluator_id',
                    auth()->user()->id
                )
            )
            ->when(
                !is_null(request('evaluator')),
                fn(Builder $builder) => $builder->where(
                    'evaluator_id',
                    request('evaluator')
                )
            )
            ->when(
                !is_null(request('evaluation_status')) &&
                    $this->checkEvaluationStatus(request('evaluation_status')),
                function (Builder $builder) {
                    if (request('evaluation_status') === 'Evaluation OverDue') {
                        $builder
                            ->where(function ($query) {
                                $query
                                    ->where('status', '=', Result::ACTIVE)
                                    ->orWhere('status', '=', Result::RESUBMIT);
                            })
                            ->whereDate(
                                'evaluation_due_date',
                                '<',
                                now()->format('Y-m-d')
                            );
                    } elseif (
                        request('evaluation_status') === 'Evaluation Due'
                    ) {
                        $builder
                            ->where(function ($query) {
                                $query
                                    ->where('status', '=', Result::ACTIVE)
                                    ->orWhere('status', '=', Result::RESUBMIT);
                            })
                            ->where(
                                'evaluation_due_date',
                                '>',
                                now()->format('Y-m-d')
                            );
                    } elseif (
                        request('evaluation_status') === 'Evaluation Completed'
                    ) {
                        $builder->where('status', '=', Result::EVALUATED);
                    }
                }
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
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->whereHas(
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
            )
            ->when(
                !is_null(request('assignment_type')) &&
                    $this->checkAssignmentType(request('assignment_type')),
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->whereHas(
                        'student_assignment',
                        function (Builder $query) {
                            $query->whereRelation(
                                'assignment',
                                'assignment_type',
                                '=',
                                request('assignment_type')
                            );
                        }
                    )
                )
            )
            ->when(
                !is_null(request('batch_ids')) &&
                    $this->checkBatchIds(request('batch_ids')),
                fn(Builder $builder) => $builder->whereRelation(
                    'student_assignment.enrollment.batch',
                    fn(Builder $query) => $query->whereIn(
                        'id',
                        request('batch_ids')
                    )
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
                !is_null(request('submitted_date_from')) &&
                    $this->checkSubmittedDatesForIndex([
                        'submitted_date_from' => request('submitted_date_from')
                    ]),
                function (Builder $builder) {
                    $submittedDateFrom = Carbon::make(
                        request('submitted_date_from')
                    )?->format('Y-m-d');
                    if (!is_null(request('submitted_date_to'))) {
                        $submittedDateTo = Carbon::make(
                            request('submitted_date_to')
                        )?->format('Y-m-d');
                        return $builder->whereBetween('submitted_date', [
                            $submittedDateFrom,
                            $submittedDateTo
                        ]);
                    }

                    return $builder->where(
                        'submitted_date',
                        '>=',
                        $submittedDateFrom
                    );
                }
            )
            ->when(
                !is_null(request('submitted_date_to')) &&
                    !request('submitted_date_from'),
                fn(Builder $builder) => $builder->where(
                    'submitted_date',
                    '<=',
                    Carbon::make(request('submitted_date_to'))?->format('Y-m-d')
                )
            )
            ->when(
                !is_null(request('evaluation_date_from')) &&
                    $this->checkEvaluationDate([
                        'evaluation_date_from' => request(
                            'evaluation_date_from'
                        )
                    ]),
                function (Builder $builder) {
                    $EvaluationDateFrom = Carbon::make(
                        request('evaluation_date_from')
                    )?->format('Y-m-d');
                    if (!is_null(request('evaluation_date_to'))) {
                        $evaluationDateTo = Carbon::make(
                            request('evaluation_date_to')
                        )?->format('Y-m-d');
                        return $builder->whereBetween('evaluation_date', [
                            $EvaluationDateFrom,
                            $evaluationDateTo
                        ]);
                    }

                    return $builder->where(
                        'evaluation_date',
                        '>=',
                        $EvaluationDateFrom
                    );
                }
            )
            ->when(
                !is_null(request('evaluation_date_to')) &&
                    !request('evaluation_date_from'),
                fn(Builder $builder) => $builder->where(
                    'evaluation_date',
                    '<=',
                    Carbon::make(request('evaluation_date_to'))?->format(
                        'Y-m-d'
                    )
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
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student_assignment',
                            'id',
                            'LIKE',
                            '%' . '%' . request('search') . '%'
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereHas(
                                'assignment',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'topic',
                                    'title',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                            )
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereRelation(
                                'assignment',
                                'topic_id',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereRelation(
                                'assignment',
                                'assignment_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereRelation(
                                'enrollment',
                                'enrollment_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhere('assignment_id', request('search'));
                })
            )
            ->with($relations)
            ->latest('backlog_days')
            ->orderBy('submitted_date');
    }

    private function checkEvaluationStatus($data): bool
    {
        Validator::make(
            ['type' => $data],
            [
                'type' => [
                    Rule::in([
                        'All',
                        'Evaluation Due',
                        'Evaluation OverDue',
                        'Evaluation Completed'
                    ])
                ]
            ]
        )->validate();

        return true;
    }

    private function checkEvaluationDate($data): array
    {
        $validatedData = Validator::make($data, [
            'evaluation_date_from' => ['required', 'date_format:Y-m-d'],
            'evaluation_date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after:evaluation_date_from'
            ]
        ])->validate();
        return $validatedData;
    }

    private function checkAssignmentType($data): bool
    {
        Validator::make(
            ['type' => $data],
            [
                'type' => [
                    'integer',
                    Rule::in([
                        Assignment::TYPE_SUBJECTIVE,
                        Assignment::TYPE_WRITTEN
                    ])
                ]
            ]
        )->validate();

        return true;
    }

    private function checkBatchIds($data): bool
    {
        Validator::make(
            ['ids' => $data],
            ['ids' => ['array'], 'ids.*' => ['exists:course_batches,id']],
            [
                'ids.array' => 'Batch ids should be an array',
                'ids.*.exists' => 'Id should exist in the course batches'
            ]
        )->validate();

        return true;
    }

    private function checkSubmittedDatesForIndex($data): array
    {
        $validatedData = Validator::make($data, [
            'submitted_date_from' => ['required', 'date_format:Y-m-d'],
            'submitted_date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after:submitted_date_from'
            ]
        ])->validate();
        return $validatedData;
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithTotalSearch(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchSubmittedCount(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', Result::ACTIVE)
            ->where('evaluation_due_date', '>', now()->format('Y-m-d'))
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchBacklogCount(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where(function ($query) {
                $query
                    ->where('status', '=', Result::ACTIVE)
                    ->orWhere('status', '=', Result::RESUBMIT);
            })
            ->whereDate('evaluation_due_date', '<', now()->format('Y-m-d'))
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchEvaluatedCount(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', Result::EVALUATED)
            ->count();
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
        return $this->searchQuery($relations)->count($columns);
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
        return $this->searchQuery($relations)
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
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function allResultIds(
        array $columns = ['id'],
        array $relations = []
    ): mixed {
        return $this->searchQueryForRoundRobin()
            ->with($relations)
            ->latest()
            ->get($columns);
    }

    protected function searchQueryForRoundRobin()
    {
        return $this->model
            ::query()
            ->where('status', '!=', Result::RESUBMIT)
            ->where('status', '!=', Result::DEACTIVE)
            ->where('is_review_done', 0)
            ->whereHas('student_assignment', function ($query) {
                $query->whereHas('enrollment', function ($query) {
                    $query->whereRelation(
                        'course',
                        'id',
                        '=',
                        request('course_id')
                    );
                });
            })
            ->when(
                !is_null(request('evaluator')),
                fn(Builder $builder) => $builder->where(
                    'evaluator_id',
                    request('evaluator')
                )
            )
            ->when(
                !is_null(request('evaluation_status')) &&
                    $this->checkEvaluationStatus(request('evaluation_status')),
                function (Builder $builder) {
                    if (request('evaluation_status') === 'Evaluation OverDue') {
                        $builder
                            ->where('status', '=', Result::ACTIVE)
                            ->whereDate(
                                'evaluation_due_date',
                                '<',
                                now()->format('Y-m-d')
                            );
                    } elseif (
                        request('evaluation_status') === 'Evaluation Due'
                    ) {
                        $builder
                            ->where('status', '=', Result::ACTIVE)
                            ->where(
                                'evaluation_due_date',
                                '>',
                                now()->format('Y-m-d')
                            );
                    } elseif (
                        request('evaluation_status') === 'Evaluation Completed'
                    ) {
                        $builder->where('status', '=', Result::EVALUATED);
                    }
                }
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
                !is_null(request('assignment_type')) &&
                    $this->checkAssignmentType(request('assignment_type')),
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->whereHas(
                        'student_assignment',
                        function (Builder $query) {
                            $query->whereRelation(
                                'assignment',
                                'assignment_type',
                                '=',
                                request('assignment_type')
                            );
                        }
                    )
                )
            )
            ->when(
                !is_null(request('batch_ids')) &&
                    $this->checkBatchIds(request('batch_ids')),
                fn(Builder $builder) => $builder->whereRelation(
                    'student_assignment.enrollment.batch',
                    fn(Builder $query) => $query->whereIn(
                        'id',
                        request('batch_ids')
                    )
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
                )?->format('Y-m-d');
                if (!is_null(request('submitted_date_to'))) {
                    $submittedDateTo = Carbon::make(
                        request('submitted_date_to')
                    )
                        ?->addDay()
                        ->format('Y-m-d');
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
                        ?->addDay()
                        ->format('Y-m-d')
                )
            )
            ->when(!is_null(request('evaluation_date_from')), function (
                Builder $builder
            ) {
                $EvaluationDateFrom = Carbon::make(
                    request('evaluation_date_from')
                )?->format('Y-m-d');
                if (!is_null(request('evaluation_date_to'))) {
                    $evaluationDateTo = Carbon::make(
                        request('evaluation_date_to')
                    )
                        ?->addDay()
                        ->format('Y-m-d');
                    return $builder->whereBetween('evaluation_date', [
                        $EvaluationDateFrom,
                        $evaluationDateTo
                    ]);
                }

                return $builder->where(
                    'evaluation_date',
                    '>',
                    $EvaluationDateFrom
                );
            })
            ->when(
                !is_null(request('evaluation_date_to')) &&
                    !request('evaluation_date_from'),
                fn(Builder $builder) => $builder->where(
                    'evaluation_date',
                    '<',
                    Carbon::make(request('evaluation_date_to'))
                        ?->addDays()
                        ->format('Y-m-d')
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
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereHas(
                                'assignment',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'topic',
                                    'title',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                            )
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereRelation(
                                'assignment',
                                'topic_id',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder->whereRelation(
                                'enrollment',
                                'enrollment_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        );
                })
            );
    }

    /**
     * @return mixed
     */
    public function getPendinAssignmentcount(): mixed
    {
        return $this->searchQueryForRoundRobin()->count();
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
        return $this->searchQuery($relations)->get($columns);
    }

    /**
     * @param $evaluatorId
     * @return int
     */
    public function getEvaluatorPendingAssignment($evaluatorId): int
    {
        return $this->model
            ::query()
            ->where(function ($query) {
                $query
                    ->where('status', '=', Result::ACTIVE)
                    ->orWhere('status', '=', Result::RESUBMIT);
            })
            ->where('evaluation_due_date', '>', now()->format('Y-m-d'))
            ->where('evaluator_id', $evaluatorId)
            ->count();
    }

    /**
     * @param $evaluatorId
     * @return int
     */
    public function getEvaluatorTotalAssignment($evaluatorId): int
    {
        return $this->model
            ::query()
            ->where('latest', 1)
            ->where('evaluator_id', $evaluatorId)
            ->count();
    }

    /**
     * @param $evaluatorId
     * @return int
     */
    public function getEvaluatorBacklogAssignment($evaluatorId): int
    {
        return $this->model
            ::query()
            ->where(function ($query) {
                $query
                    ->where('status', '=', Result::ACTIVE)
                    ->orWhere('status', '=', Result::RESUBMIT);
            })
            ->whereDate('evaluation_due_date', '<', now()->format('Y-m-d'))
            ->where('evaluator_id', $evaluatorId)
            ->count();
    }

    /**
     * @param $formar_evaluator_id
     * @param $new_evaluator_id
     * @return mixed
     */
    public function assignEvaluatorSingle(
        $formar_evaluator_id,
        $new_evaluator_id
    ): mixed {
        return $this->model
            ::query()
            ->where('evaluator_id', $formar_evaluator_id)
            ->where('is_review_done', 0)
            ->update([
                'evaluator_id' => $new_evaluator_id
            ]);
    }

    /**
     * @return Collection
     */
    public function resultsForZipDownload(): Collection
    {
        if (
            !is_null(request('submitted_date_from')) &&
            !is_null(request('submitted_date_to'))
        ) {
            $data = $this->checkSubmittedDatesForZip([
                'submitted_date_from' => request('submitted_date_from'),
                'submitted_date_to' => request('submitted_date_to')
            ]);
            return $this->model
                ::query()
                ->whereBetween('submitted_date', [
                    'submitted_date_from' => $data['submitted_date_from'],
                    'submitted_date_to' => $data['submitted_date_to']
                ])
                ->with(['student'])
                ->get();
        }
        return $this->model
            ::query()
            ->where(
                'submitted_date',
                '>',
                today()
                    ->subDays(7)
                    ->format('Y-m-d')
            )
            ->with(['student'])
            ->get();
    }

    private function checkSubmittedDatesForZip($data): array
    {
        $validatedData = Validator::make($data, [
            'submitted_date_from' => ['required', 'date_format:Y-m-d'],
            'submitted_date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after:submitted_date_from'
            ]
        ])->validate();
        if (
            $validatedData['submitted_date_to'] &&
            Carbon::make($validatedData['submitted_date_to'])?->lt(
                Carbon::make($validatedData['submitted_date_from'])?->addDays(6)
            )
        ) {
            return $validatedData;
        }
        $validatedData['submitted_date_to'] = Carbon::make(
            $validatedData['submitted_date_from']
        )?->addDays(7);
        return $validatedData;
    }

    /**
     * @param $assignment_id
     * @param $student_id
     * @return mixed
     */
    public function getStudentAssignmentResubmissionList(
        $assignment_id,
        $student_id
    ): mixed {
        return $this->model
            ::query()
            ->where('status', Result::RESUBMIT)
            ->where('assignment_id', $assignment_id)
            ->where('student_id', $student_id)
            ->get();
    }

    /**
     * @return int
     */
    public function totalResultsWhereStatusIsPending(): int
    {
        return $this->model
            ::query()
            ->where('status', Result::ACTIVE)
            ->where(
                'results.evaluation_due_date',
                '>=',
                today()->format('Y-m-d')
            )
            ->count();
    }

    /**
     * @return int
     */
    public function totalResultsWhereStatusIsBacklog(): int
    {
        return $this->model
            ::query()
            ->where('results.status', '=', Result::ACTIVE)
            ->where(
                'results.evaluation_due_date',
                '<',
                today()->format('Y-m-d')
            )
            ->count();
    }

    /**
     * @return int
     */
    public function totalResultsWhereStatusIsEvaluated(): int
    {
        return $this->model
            ::query()
            ->where('status', Result::EVALUATED)
            ->count();
    }

    /**
     * @return int
     */
    public function totalResults(): int
    {
        return $this->model::query()->count();
    }

    private function checkCourseIds($data): bool
    {
        Validator::make(
            ['ids' => $data],
            ['ids' => ['array'], 'ids.*' => ['exists:courses,id']],
            [
                'ids.array' => 'Course id should be an array',
                'ids.*.exists' => 'Id should exist in the courses'
            ]
        )->validate();

        return true;
    }
}

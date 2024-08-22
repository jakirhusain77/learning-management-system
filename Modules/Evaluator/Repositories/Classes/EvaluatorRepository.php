<?php

namespace Modules\Evaluator\Repositories\Classes;

use App\Models\User;
use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Evaluator\Repositories\Interfaces\EvaluatorRepositoryInterface;
use Modules\Result\Entities\Result;

class EvaluatorRepository extends BaseRepository implements
    EvaluatorRepositoryInterface
{

    private const END_TIME = ' 23:59:59';

    /**
     * UserRepository constructor.
     *
     * @param User $model
     */
    public function __construct(User $model)
    {
        $this->model = $model;
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('evaluator_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->Where('id', request('evaluator_id'));
                })
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'evaluator_results',
                    function ($query) {
                        $query->whereHas('student_assignment', function (
                            $query
                        ) {
                            $query->whereHas('enrollment', function ($query) {
                                $query->whereHas('course', function ($query) {
                                    $query->where(
                                        'id',
                                        '=',
                                        request('course_id')
                                    );
                                });
                            });
                        });
                    }
                )
            )
            ->when(
                !is_null(request('current_date_range')),
                fn(Builder $builder) => $builder->whereHas(
                    'evaluator_results',
                    function ($query) {
                        $query->whereBetween('created_at', [
                            date(
                                'Y-m-d',
                                strtotime(
                                    '-' . request('current_date_range') . ' day'
                                )
                            ),
                            date('Y-m-d') . self::END_TIME
                        ]);
                    }
                )
            )
            ->when(
                request('date_from') && request('date_from') !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make(request('date_from'));
                    if (request('date_to') && request('date_to') !== '') {
                        $dateTo = Carbon::make(request('date_to'));
                        return $builder->whereBetween('created_at', [
                            $dateFrom,
                            $dateTo?->addDays()
                        ]);
                    }

                    return $builder->where('created_at', '>', $dateFrom);
                }
            )
            ->when(
                request('date_to') &&
                    request('date_to') !== '' &&
                    !request('date_from'),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make(request('date_to'))?->addDays()
                )
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'first_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'last_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with($relations)
            ->with('roles')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'evaluator')->orWhere('name', 'admin');
            })
            ->latest('id');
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

    private function formatDate($date)
    {
        return date('Y-m-d', strtotime($date));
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
     * @return Collection
     */
    public function topEvaluatorsWithMostResultsInBacklog(): Collection
    {
        $limit = !is_null(request('rows')) ? request('rows') : 6;
        return $this->model
            ::query()
            ->select(['id', 'full_name'])
            ->withCount([
                'evaluator_results as Backlog' => function (Builder $query) {
                    $query
                        ->where('results.status', '=', Result::ACTIVE)
                        ->where(
                            'results.evaluation_due_date',
                            '<',
                            today()->format('Y-m-d')
                        );
                },
                'evaluator_results as Pending' => function (Builder $query) {
                    $query
                        ->where('results.status', '=', Result::ACTIVE)
                        ->where(
                            'results.evaluation_due_date',
                            '>',
                            today()->format('Y-m-d')
                        );
                },
                'evaluator_results as Evaluated' => function (Builder $query) {
                    $query->where('results.status', '=', Result::EVALUATED);
                },
                'evaluator_results as Total'
            ])
            ->limit($limit)
            ->orderByDesc('Backlog')
            ->get();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_evaluator(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_active_evaluator(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '=', User::USER_APPROVED)
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_deactive_evaluator(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '=', User::USER_DISABLED)
            ->count();
    }

    public function total_assignments(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->select(['id'])
            ->withCount(['evaluator_results as total_assignments_count'])
            ->get()
            ->sum('total_assignments_count');
    }

    public function total_pending_assignments(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->select(['id'])
            ->withCount([
                'evaluator_results as pending_assignments_count' => function (
                    Builder $query
                ) {
                    $query
                        ->where('is_email_sent', '=', 0)
                        ->whereBetween('submitted_date', [
                            date('Y-m-d', strtotime('-' . 7 . ' day')),
                            date('Y-m-d') . self::END_TIME
                        ]);
                }
            ])
            ->get()
            ->sum('pending_assignments_count');
    }

    public function total_backlog_assignments(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->select(['id'])
            ->withCount([
                'evaluator_results as backlog_assignments_count' => function (
                    Builder $query
                ) {
                    $query
                        ->where(
                            'submitted_date',
                            '<=',
                            date('Y-m-d', strtotime('-' . 7 . ' day')) .
                                self::END_TIME
                        )
                        ->where('is_email_sent', '=', 0);
                }
            ])
            ->get()
            ->sum('backlog_assignments_count');
    }
}

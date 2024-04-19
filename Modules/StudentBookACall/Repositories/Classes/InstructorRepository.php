<?php

namespace Modules\StudentBookACall\Repositories\Classes;

use App\Models\User;
use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\StudentBookACall\Repositories\Interfaces\InstructorRepositoryInterface;
use Modules\Result\Entities\Result;

class InstructorRepository extends BaseRepository implements
    InstructorRepositoryInterface
{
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
                !is_null(request('instructor_id')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query->Where('id', request('instructor_id'));
                })
            )
            ->when(
                !is_null(request('course_id')),
                function (Builder $builder) {
                    $builder->whereHas('instructor_results.course', function ($query) {
                        $query->where('id', '=', request('course_id'));
                    });
                }
            )
            ->when(
                !is_null(request('current_date_range')),
                function (Builder $builder) {
                    $builder->whereHas('instructor_results', function ($query) {
                        $query->whereBetween('created_at', [
                            date(
                                'Y-m-d',
                                strtotime(
                                    '-' . request('current_date_range') . ' day'
                                )
                            ),
                            date('Y-m-d') . ' 23:59:57'
                        ]);
                    });
                }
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
                fn (Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make(request('date_to'))?->addDays()
                )
            )
            ->when(
                !is_null(request('status')),
                fn (Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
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
                $q->where('name', 'instructor');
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
     * @param array $relations
     * @return mixed
     */
    public function totalInstructors(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function totalActiveInstructors(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '=', User::USER_APPROVED)
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function totalDeactiveInstructors(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '=', User::USER_DISABLED)
            ->count();
    }
}

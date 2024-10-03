<?php

namespace Modules\StudentBookACall\Repositories\Classes;

use App\Models\User;
use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\StudentBookACall\Repositories\Interfaces\TeamInstructorRepositoryInterface;
use Modules\StudentBookACall\Helpers\TimezoneHelper;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Modules\StudentBookACall\Entities\Team;
use Modules\StudentBookACall\Repositories\Interfaces\StudentTeamRepositoryInterface;

class StudentTeamRepository extends BaseRepository implements StudentTeamRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Team $model
     */
    public function __construct(Team $model)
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
            // Exclude teams with status 2 or 4
            ->whereNotIn('status', [2])
            ->when(
                !is_null(request('team_id')),
                fn (Builder $builder) => $builder->where('id', request('team_id'))
            )
            // Filter by date range if date_from is provided
            ->when(
                request('date_from') && request('date_from') !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make(request('date_from'));
                    if (request('date_to') && request('date_to') !== '') {
                        $dateTo = Carbon::make(request('date_to'));
                        return $builder->whereBetween('created_at', [
                            $dateFrom,
                            $dateTo->addDay() // Add a day to include the end date
                        ]);
                    }
                    return $builder->where('created_at', '>', $dateFrom);
                }
            )
            // Filter by date_to if date_from is not provided
            ->when(
                request('date_to') && request('date_to') !== '' && !request('date_from'),
                fn (Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make(request('date_to'))->addDay() // Add a day to include the end date
                )
            )
            // Filter by status if provided (excluding 2 and 4)
            ->when(
                !is_null(request('status')),
                fn (Builder $builder) => $builder->where('status', request('status'))
            )
            // Filter by search term if provided
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $searchTerm = '%' . request('search') . '%';
                    $query
                        ->where('title', 'LIKE', $searchTerm)
                        ->orWhere('type', 'LIKE', $searchTerm);
                })
            )
            // Eager load relations if provided
            ->with($relations)
            // Order by ID in descending order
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
    public function totalTeams(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }
}

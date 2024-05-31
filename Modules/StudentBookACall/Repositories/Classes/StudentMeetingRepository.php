<?php

namespace Modules\StudentBookACall\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Helpers\TimezoneHelper;
use Modules\StudentBookACall\Repositories\Interfaces\StudentMeetingRepositoryInterface;

class StudentMeetingRepository extends BaseRepository implements
    StudentMeetingRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param BookACallMeeting $model
     */
    public function __construct(BookACallMeeting $model)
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
        $timezone = TimezoneHelper::getUserTimezone(Auth::user()->id);
        $now = Carbon::now($timezone);
        $now = $now->subHours(5)->subMinutes(30)->toIso8601String();

        return $this->model
            ::query()
            ->where('event_status', BookACallMeeting::ACTIVE_EVENT)
            ->where("student_id", request('studentId'))
            ->when(
                request('meeting_status') == "default",
                fn (Builder $builder) => $builder->whereDate('start_time', '>', $now)->where('meeting_status','!=', "CANCELLED")
            )
            ->when(
                request('meeting_status') == "cancelled_calls",
                fn (Builder $builder) => $builder->where('meeting_status', "CANCELLED")
            )

            ->when(
                request('meeting_status') == "passed_calls",
                fn (Builder $builder) => $builder->whereDate('start_time', '<', $now)->where('meeting_status','!=', "CANCELLED")
            )

           ->when(
                request('meeting_status') == "upcoming_calls",
                fn (Builder $builder) => $builder->whereDate('start_time', '>', $now)->where('meeting_status','!=', "CANCELLED")
            )
            ->when(
                !is_null(request('student_id')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query->Where('id', request('student_id'));
                })
            )

            ->when(
                !is_null(request('status')),
                fn (Builder $builder) => $builder->where(
                    'meeting_status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with($relations)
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
    public function totalMeetings(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }
}

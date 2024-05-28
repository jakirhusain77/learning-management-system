<?php

namespace Modules\StudentBookACall\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Entities\BookACallMeetingBooking;
use Modules\StudentBookACall\Repositories\Interfaces\MeetingRepositoryInterface;

class MeetingRepository extends BaseRepository implements
    MeetingRepositoryInterface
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
        $timezone = env('MEETING_TIMEZONE');
    $now = Carbon::now($timezone);
        return $this->model
            ::query()
            ->where("event_status", BookACallMeeting::ACTIVE_EVENT)
            ->when(
                request('meeting_status') == "MISSED",
                fn (Builder $builder) => $builder->where('meeting_status', "MISSED")
            )
            ->when(
                request('meeting_status') == "CANCELLED",
                fn (Builder $builder) => $builder->where('meeting_status', "CANCELLED")
            )

         ->when(
                request('meeting_status') == "today_calls",
                function (Builder $builder) use ($timezone) {
                    $now = Carbon::now($timezone);

                    // Get the current date in the timezone
                    $today = $now->toDateString();

                    // Get the current time in the timezone
                    $currentTime = $now->toTimeString();

                    return $builder->whereDate('start_time', '=', $today)
                                ->where('start_time', '>=', $now->toIso8601String());
                }
            )
            ->when(
                request('meeting_status') == "upcoming_calls",
                function (Builder $builder) use ($timezone) {
                    $now = Carbon::now($timezone);

                    // Get tomorrow's date in the timezone
                    $tomorrow = $now->copy()->addDay()->toDateString();

                    return $builder->whereDate('start_time', '>=', $tomorrow);
                }
            )
           ->when(
    request('meeting_status') == "passed_calls",
    function (Builder $builder) use ($timezone) {
        $now = Carbon::now($timezone)->toIso8601String();

        return $builder->where('start_time', '<', $now);
    }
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

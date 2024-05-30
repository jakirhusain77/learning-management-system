<?php

namespace Modules\StudentBookACall\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Repositories\Interfaces\PersonalMeetingRepositoryInterface;

class PersonalMeetingRepository extends BaseRepository implements
    PersonalMeetingRepositoryInterface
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
    $userId = Auth::user()->id;

    // Logging userId and request parameters for debugging
    Log::info('User ID: ' . $userId);
    Log::info('Request meeting_status: ' . request('meeting_status'));
    Log::info('Request search: ' . request('search'));

    return $this->model
        ::query()
        ->where("event_status", BookACallMeeting::ACTIVE_EVENT)
        ->when(
            request('meeting_status') == "MISSED",
            fn (Builder $builder) => $builder->where('meeting_status', "MISSED")
                ->where('instructor_id', $userId)
        )
        ->when(
            request('meeting_status') == "CANCELLED",
            fn (Builder $builder) => $builder
                ->where('meeting_status', "CANCELLED")
                ->where('instructor_id', $userId)
        )
        ->when(
            request('meeting_status') == "today_calls",
            function (Builder $builder) use ($timezone, $userId) {
                $now = Carbon::now($timezone);
                $today = $now->toDateString();
                return $builder->whereDate('start_time', '=', $today)
                    ->where('instructor_id', $userId)->whereNotIn('meeting_status', ["CANCELLED","MISSED"]);
            }
        )
        ->when(
            request('meeting_status') == "upcoming_calls",
            function (Builder $builder) use ($timezone, $userId) {
                $now = Carbon::now($timezone);
                $tomorrow = $now->copy()->addDay();
                return $builder->where('start_time', '>=', $tomorrow)
                    ->where('instructor_id', $userId)->whereNotIn('meeting_status', ["CANCELLED","MISSED"]);
            }
        )
          ->when(
            request('meeting_status') == "passed_calls",
            function (Builder $builder) use ($timezone, $userId) {
                $now = Carbon::now($timezone);
                $yesterday = $now->copy();  // Get yesterday's date
                return $builder->where('start_time', '<', $yesterday)
                    ->where('instructor_id', $userId)->whereNotIn('meeting_status', ["CANCELLED","MISSED"]);
            }
        )
        ->when(
            !is_null(request('search')),
            fn (Builder $builder) => $builder->where(function ($query) {
                $query->where('name', 'LIKE', '%' . request('search') . '%');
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

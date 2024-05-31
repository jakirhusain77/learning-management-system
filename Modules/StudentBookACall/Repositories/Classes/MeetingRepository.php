<?php

namespace Modules\StudentBookACall\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Entities\BookACallMeetingBooking;
use Modules\StudentBookACall\Helpers\TimezoneHelper;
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
        $userId = request('userId');
        $timezone = TimezoneHelper::getUserTimezone( $userId);
        $now = Carbon::now($timezone);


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
                function (Builder $builder) use ($timezone) {
                    $now = Carbon::now($timezone);
                    $today = $now->toDateString();
                    $userId = request('userId');
                    return $builder->whereDate('start_time', '=', $today)
                            ->where('instructor_id', $userId)->whereNotIn('meeting_status', ["CANCELLED","MISSED"]);
                }
            )
          ->when(
                request('meeting_status') == "upcoming_calls",
                function (Builder $builder) use ($timezone) {
                    $now = Carbon::now($timezone);
                    $tomorrow = $now->copy()->addDay();
                    $userId = request('userId');
                    return $builder->where('start_time', '>=', $tomorrow)
                                ->where('instructor_id', $userId)->whereNotIn('meeting_status', ["CANCELLED","MISSED"]);
                }
            )
            ->when(
                request('meeting_status') == "passed_calls",
                function (Builder $builder) use ($timezone) {
                    $now = Carbon::now($timezone);
                    $today = $now->toDateString();
                    $userId = request('userId');
                    $userId = request('userId');

                    return $builder->where('start_time', '<', $today)
                    ->where('instructor_id', $userId)->whereNotIn('meeting_status', ["CANCELLED","MISSED"]);
                }
            )
                ->when(!is_null(request('search')), function (Builder $builder) {
                $builder->whereHas('student', function ($query) {
                    $query->where('full_name', 'LIKE', '%' . request('search') . '%')
                    ->orWhere('email', 'LIKE', '%' . request('search') . '%')
                      ->orWhere('phone', '%' . request('search') . '%');
                });
            })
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

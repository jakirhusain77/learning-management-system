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
        $timezone = TimezoneHelper::getUserTimezone($userId);

        return $this->model
            ::query()
            ->where("event_status", BookACallMeeting::ACTIVE_EVENT)
            ->where("instructor_id", $userId)
            ->when(
                request('meeting_status') == "default",
                fn (Builder $builder) => $builder
                    ->where('meeting_date', '=', Carbon::today($timezone))
                    ->whereNotIn('meeting_status', ["CANCELLED", "MISSED"])
            )
            ->when(
                request('meeting_status') == "MISSED",
                fn (Builder $builder) => $builder->where('meeting_status', "MISSED")
            )
            ->when(
                request('meeting_status') == "CANCELLED",
                fn (Builder $builder) => $builder
                    ->where('meeting_status', "CANCELLED")
            )

            ->when(
                request('meeting_status') == "today_calls",
                fn (Builder $builder) => $builder
                    ->where('meeting_date', '=', Carbon::today($timezone))
                    ->whereNotIn('meeting_status', ["CANCELLED", "MISSED"])
            )
            ->when(
                request('meeting_status') == "upcoming_calls",
                fn (Builder $builder) => $builder
                    ->where('meeting_date', '>', Carbon::today($timezone))
                    ->whereNotIn('meeting_status', ["CANCELLED", "MISSED"])
            )
            ->when(
                request('meeting_status') == "passed_calls",
                fn (Builder $builder) => $builder
                    ->where('meeting_date', '<', Carbon::today($timezone))
                    ->whereNotIn('meeting_status', ["CANCELLED", "MISSED"])
            )
            ->when(!is_null(request('search')), function (Builder $builder) {
                $builder->whereHas('student', function ($query) {
                    $query->where('full_name', 'LIKE', '%' . request('search') . '%')
                        ->orWhere('email', 'LIKE', '%' . request('search') . '%')
                        ->orWhere('phone', 'LIKE','%' . request('search') . '%');
                });
            })
            ->with($relations)
            ->latest('id');
    }



     /**
     * @param array $relations
     * @return int
     */
    public function todayCalls(array $relations = []): int
    {
        $userId = request('userId');
        $timezone = TimezoneHelper::getUserTimezone($userId);

         $now = Carbon::today($timezone);
         return $this->searchQuery($relations)
            ->where('meeting_date',$now)
            ->where('event_status',BookACallMeeting::ACTIVE_EVENT)
            ->whereNotIn('meeting_status', ["CANCELLED","MISSED"])
                    ->where('instructor_id', $userId)
                    ->count();
    }


     /**
     * @param array $relations
     * @return int
     */
    public function upcomingMeetingsCallsCount(array $relations = []): int
    {
        $userId = request('userId');
        $timezone = TimezoneHelper::getUserTimezone($userId);
        $now = Carbon::today($timezone);

         return $this->searchQuery($relations)
            ->where('meeting_date', '>', $now)
                ->where('instructor_id', $userId)
                ->where('event_status',BookACallMeeting::ACTIVE_EVENT)
                ->whereNotIn('meeting_status', ["CANCELLED","MISSED"])
                ->count();
    }

    /**
     * @param array $relations
     * @return int
     */
    public function missedCallsCount(array $relations = []): int
    {
        $userId = request('userId');
       return $this->searchQuery($relations)
        ->where('meeting_status', 'MISSED')
        ->where('event_status',BookACallMeeting::ACTIVE_EVENT)
        ->where('instructor_id', $userId)->count();
    }

     /**
     * @param array $relations
     * @return int
     */
    public function cancelledCallsCount(array $relations = []): int
    {
        $userId = request('userId');
       return $this->searchQuery($relations)
        ->where('meeting_status', 'CANCELLED')
        ->where('event_status',BookACallMeeting::ACTIVE_EVENT)
        ->where('instructor_id', $userId)->count();
    }

      /**
     * @param array $relations
     * @return int
     */
    public function passedCallsCount(array $relations = []): int
    {
         $userId = request('userId');
        $timezone = TimezoneHelper::getUserTimezone($userId);
        $now = Carbon::today($timezone);

         return $this->searchQuery($relations)
            ->where('meeting_date', '<', $now)
            ->where('event_status',BookACallMeeting::ACTIVE_EVENT)
            ->where('instructor_id', $userId)
            ->whereNotIn('meeting_status', ["CANCELLED","MISSED"])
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

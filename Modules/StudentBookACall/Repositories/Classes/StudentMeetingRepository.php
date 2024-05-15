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
        return $this->model
            ::query()
            ->where('event_status', BookACallMeeting::ACTIVE_EVENT)
            ->when(
                request('meeting_status') == "MISSED",
                fn (Builder $builder) => $builder->where('meeting_status', "MISSED")
            )
            ->when(
                request('meeting_status') == "CANCELLED",
                fn (Builder $builder) => $builder->where('meeting_status', "CANCELLED")
            )
            ->when(
                request('meeting_date') == Carbon::today($timezone)->format('Y-m-d'),
                fn (Builder $builder) => $builder->whereDate('meeting_date', '=', Carbon::today($timezone))
            )
            ->when(
                request('meeting_date') > Carbon::today($timezone)->format('Y-m-d'),
                fn (Builder $builder) => $builder->whereDate('meeting_date', '>=', Carbon::tomorrow($timezone))
            )
            ->when(
                request('meeting_date') < Carbon::today($timezone)->format('Y-m-d') && request('meeting_status') != "MISSED" && request('meeting_status') != "CANCELLED",
                fn (Builder $builder) => $builder->whereDate('meeting_date', '<', Carbon::today($timezone))
            )
            ->when(
                !is_null(request('studentId')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query->Where('student_id', request('studentId'));
                })
            )
            ->when(
                !is_null(request('student_id')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query->Where('id', request('student_id'));
                })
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

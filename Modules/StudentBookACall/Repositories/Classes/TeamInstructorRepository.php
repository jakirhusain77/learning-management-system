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

class TeamInstructorRepository extends BaseRepository implements
    TeamInstructorRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param User $model
     */
public function __construct(User $model, Request $request)
{
    $this->model = $model;

    $baseApiUrl = env('MEETING_API_BASE_URL');
    $teamIds = $request->query('teamIds', []);
    $teamsAll = $request->query('teams', '');

    // if ($teamsAll === 'all') {
    //     // Retrieve all instructors who have a meeting_id
    //     $allInstructors = User::whereNotNull('meeting_id')
    //         ->pluck('id');

    //     if ($allInstructors->isNotEmpty()) {
    //         $request->merge(['memberOfTeam' => $allInstructors->toArray()]);
    //     } else {
    //         $request->merge(['memberOfTeam' => []]);
    //     }
    // }
     if (!empty($teamIds) && is_array($teamIds)) {
        $queryString = http_build_query(['teamIds' => $teamIds]);
        $apiEndpoint = "{$baseApiUrl}teams?{$queryString}";

        $response = Http::get($apiEndpoint);

        if ($response->failed()) {
            throw new \Exception('Failed to retrieve data from the external API.');
        }

        $responseData = $response->json();

        if (!isset($responseData['data'])) {
            throw new \Exception('Invalid response structure from the external API.');
        }

        $memberOfTeam = [];
        foreach ($responseData['data'] as $team) {
            if (isset($team['teamMembers']) && is_array($team['teamMembers'])) {
                foreach ($team['teamMembers'] as $member) {
                    if (isset($member['id'])) {
                        $memberOfTeam[] = $member['id'];
                    }
                }
            }
        }

        if (!empty($memberOfTeam)) {
            $members = User::whereIn('meeting_id', $memberOfTeam)->pluck('id');

            if ($members->isNotEmpty()) {
                $request->merge(['memberOfTeam' => $members->toArray()]);
            } else {
                $request->merge(['memberOfTeam' => []]);
            }
        } else {
            $request->merge(['memberOfTeam' => []]);
        }
    }
     else {
        // $request->merge(['memberOfTeam' => []]);

        // Retrieve all instructors who have a meeting_id
        $allInstructors = User::whereNotNull('meeting_id')
            ->pluck('id');

        if ($allInstructors->isNotEmpty()) {
            $request->merge(['memberOfTeam' => $allInstructors->toArray()]);
        } else {
            $request->merge(['memberOfTeam' => []]);
        }
    }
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
            ->where('status', User::USER_APPROVED)
            ->whereIn('id', request('memberOfTeam'))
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
            ->whereNotNull('meeting_id')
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

    /**
     * @param array $relations
     * @return int
     */
    public function totalCallsCount(array $relations = []): int
    {
        return $this->searchQuery($relations)
            ->whereHas('meetings', function ($query) {
                $query->whereNotNull('id'); // Ensures we are counting only existing meetings
            })
            ->withCount('meetings')
            ->get()
            ->sum('meetings_count'); // Sums up the count of meetings
    }

    /**
     * @param array $relations
     * @return int
     */
    public function todayCalls(array $relations = []): int
    {
        $userId = request('userId');
        $timezone = TimezoneHelper::getUserTimezone($userId);
        $today = Carbon::today($timezone)->toDateString();

        return $this->searchQuery($relations)
            ->withCount(['meetings as today_meetings_count' => function ($query) use ($today) {
                $query->where('meeting_date', $today)
                    ->whereNotIn('meeting_status', ["CANCELLED", "MISSED"]);
            }])
            ->get()
            ->sum('today_meetings_count');
    }

    /**
     * @param array $relations
     * @return int
     */
    public function upcomingMeetingsCallsCount(array $relations = []): int
    {
        $userId = request('userId');
        $timezone = TimezoneHelper::getUserTimezone($userId);
        $today = Carbon::today($timezone)->toDateString();

        return $this->searchQuery($relations)
            ->withCount(['meetings as upcoming_meetings_count' => function ($query) use ($today) {
                $query->where('meeting_date', '>' , $today)
                    ->whereNotIn('meeting_status', ["CANCELLED", "MISSED"]);
            }])
            ->get()
            ->sum('upcoming_meetings_count');
    }

    /**
     * @param array $relations
     * @return int
     */
    public function passedCallsCount(array $relations = []): int
    {
        $userId = request('userId');
        $timezone = TimezoneHelper::getUserTimezone($userId);
        $today = Carbon::today($timezone)->toDateString();

        return $this->searchQuery($relations)
            ->withCount(['meetings as passed_meetings_count' => function ($query) use ($today) {
                $query->where('meeting_date', '<' , $today)
                    ->whereNotIn('meeting_status', ["CANCELLED", "MISSED"]);
            }])
            ->get()
            ->sum('passed_meetings_count');
    }

    /**
     * @param array $relations
     * @return int
     */
    public function missedCallsCount(array $relations = []): int
    {
        return $this->searchQuery($relations)
            ->withCount(['meetings as missed_meetings_count' => function ($query) {
                $query->where('meeting_status', "MISSED");
            }])
            ->get()
            ->sum('missed_meetings_count');
    }

    /**
     * @param array $relations
     * @return int
     */
    public function cancelledCallsCount(array $relations = []): int
    {
        return $this->searchQuery($relations)
            ->withCount(['meetings as cancelled_meetings_count' => function ($query) {
                $query->where('meeting_status', "CANCELLED");
            }])
            ->get()
            ->sum('cancelled_meetings_count');
    }

}


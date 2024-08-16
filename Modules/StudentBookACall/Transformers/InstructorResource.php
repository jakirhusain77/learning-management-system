<?php

namespace Modules\StudentBookACall\Transformers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\Team;
use Modules\StudentBookACall\Helpers\TimezoneHelper;

class InstructorResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    private function fetchTeamNames($meetingId)
    {
        // $teamMembers = [];

        // $teams = Team::where('type', 'Team Event')->get();
        // foreach ($teams as $team) {
        //     $teamMemberIds = explode(',', $team->team_members);

        //     foreach ($teamMemberIds as $teammbr) {
        //         $teamMembers[][$team->title] = $teammbr;
        //     }
        // }
        // $matchingTeams = [];
        // foreach ($teamMembers as $members) {
        //     foreach ($members as $teamName => $teamMeetingId) {
        //         if ($teamMeetingId == $meetingId) {
        //             $matchingTeams[] = $teamName;
        //         }
        //     }
        // }

        // return !empty($matchingTeams) ? $matchingTeams : [];
    }

    public function toArray($request)
    {
        $instructorId = $this->id;
        $timezone = TimezoneHelper::getUserTimezone($instructorId);

        // Get the current date and time based on the user's timezone
        $today = Carbon::today($timezone)->toDateString();

        // Initialize counters
        $cancelledCalls = 0;
        $instructorMissedCount = 0;
        $upcomingCalls = 0;
        $instructorTodayCount = 0;
        $passedCalls = 0;

        // $activeMeetings = $this->meetings;
        // foreach ($activeMeetings as $meeting) {
        //     $meetingDate = Carbon::parse($meeting->meeting_date)->setTimezone($timezone);

        //     if ($meeting->meeting_status === 'CANCELLED') {
        //         $cancelledCalls++;
        //         continue;
        //     }

        //     if ($meeting->meeting_status === 'MISSED') {
        //         $instructorMissedCount++;
        //         continue;
        //     }

        //     if ($meeting->meeting_date == $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
        //         $instructorTodayCount++;
        //     }

        //     if ($meeting->meeting_date < $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
        //         $passedCalls++;
        //     }

        //     if ($meeting->meeting_date > $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
        //         $upcomingCalls++;
        //     }
        // }

        // // Fetch the meeting_id from the User table
        // $user = User::find($instructorId);
        // $meetingId = $user->meeting_id;

        // // Fetch the team names for the instructor using the meeting_id
        // $teamNames = $this->fetchTeamNames($meetingId);

        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'status' => $this->status,
            // 'missed_calls' => $instructorMissedCount,
            // 'upcoming_calls' => $upcomingCalls,
            // 'cancelled_calls' => $cancelledCalls,
            // 'today_calls' => $instructorTodayCount,
            // 'passed_calls' => $passedCalls,
            // 'teams' => $teamNames, // Add team names to the response
            'meeting_connection' => "https://meeting-api.lawsikho.in/" . $this->first_name . "-" . $this->last_name . "-" . $this->id
        ];
    }
}

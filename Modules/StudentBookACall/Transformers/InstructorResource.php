<?php

namespace Modules\StudentBookACall\Transformers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Http;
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
    $baseApiUrl = env('MEETING_API_BASE_URL');
    $apiEndpoint = "{$baseApiUrl}teams";

    try {
        $response = Http::get($apiEndpoint);
        if ($response->successful()) {
            $responseData = $response->json();
            $teamNames = [];

            foreach ($responseData['data'] as $team) {
                foreach ($team['teamMembers'] as $member) {
                    if ($member['id'] == $meetingId) {
                        $teamNames[] = $team['name'];
                        break; // Exit the inner loop once a match is found for a team
                    }
                }
            }

            return !empty($teamNames) ? $teamNames : [];
        } else {
            Log::error('Failed to retrieve team names from the API.', ['response' => $response->body()]);
            return ['Unknown Team'];
        }
    } catch (\Exception $e) {
        Log::error('Error occurred while fetching team names.', ['error' => $e->getMessage()]);
        return ['Unknown Team'];
    }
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

    $activeMeetings = $this->meetings;
    foreach ($activeMeetings as $meeting) {
        $meetingDate = Carbon::parse($meeting->meeting_date)->setTimezone($timezone);

        if ($meeting->meeting_status === 'CANCELLED') {
            $cancelledCalls++;
            continue;
        }

        if ($meeting->meeting_status === 'MISSED') {
            $instructorMissedCount++;
            continue;
        }

        if ($meeting->meeting_date == $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
            $instructorTodayCount++;
        }

        if ($meeting->meeting_date < $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
            $passedCalls++;
        }

        if ($meeting->meeting_date > $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
            $upcomingCalls++;
        }
    }

    // Fetch the meeting_id from the User table
    $user = User::find($instructorId);
    $meetingId = $user->meeting_id;

    // Fetch the team names for the instructor using the meeting_id
    $teamNames = $this->fetchTeamNames($meetingId);

    return [
        'id' => $this->id,
        'full_name' => $this->full_name,
        'status' => $this->status,
        'missed_calls' => $instructorMissedCount,
        'upcoming_calls' => $upcomingCalls,
        'cancelled_calls' => $cancelledCalls,
        'today_calls' => $instructorTodayCount,
        'passed_calls' => $passedCalls,
        'teams' => $teamNames, // Add team names to the response
        'meeting_connection' => "https://meeting-api.lawsikho.in/" . $this->first_name . "-" . $this->last_name . "-" . $this->id
    ];
}



}

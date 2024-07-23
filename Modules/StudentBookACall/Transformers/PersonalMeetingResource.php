<?php

namespace Modules\StudentBookACall\Transformers;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Helpers\TimezoneHelper;

class PersonalMeetingResource extends JsonResource
{

    public function toArray($request)
    {
        $meeting_duration = Carbon::parse($this->start_time)->diffInMinutes(Carbon::parse($this->end_time));
        $timezone = TimezoneHelper::getUserTimezone($request->userId);
        $isAbleToJoin = Carbon::parse($this->start_time)->isPast() ? "No" : "Yes";
        $teamId = $this->team_id;

        $teamTitle = $this->teamName($teamId) ?? "Class and Acadamic";

        // Determine the team type based on the team title
        $teamType = ($teamTitle === "Class and Acadamic") ? "course" : "Team Event";
        return [
            "event_id" => $this->event_id,
            'instructor_name' => $this->instructor->full_name,
            "meeting_id" => $this->meeting_id,
            "student_name" => $this->student->full_name,
            "student_email" => $this->student->email,
            "student_phone" => $this->student->phone,
            "meeting_title" => $this->meeting_title,
            "meeting_start_time" => Carbon::parse($this->start_time, 'UTC')->setTimezone($this->adminTimeZone)->format('Y-m-d H:i:s'),
            "meeting_end_time" => Carbon::parse($this->end_time, 'UTC')->setTimezone($this->adminTimeZone)->format('Y-m-d H:i:s'),
            "meeting_link" => $this->meeting_link,
            "meeting_duration" => $meeting_duration,
            "meeting_status" => $this->meeting_status,
            "team_id" => $teamId,
            "team_title" => $this->team?->team_title,
            "student_feedback" => $this?->student_comment,
            "instructor_feedback" => $this?->instructor_comment,
            "timezone" =>  $timezone,
            "team_type" => $teamType,
            // "student_response" => $this->studentResponses ?? null,,
            "instructor_feedback" => $this?->instructor_comment,
            "feedback_status" => $this->instructor_comment ? "Yes" : "No",
            "isAbleToJoin" => $isAbleToJoin,
            "attendeeTimeZone" => $this->attendeeTimeZone,
            "adminTimeZone" => $this->adminTimeZone
        ];
    }



     public function teamName($teamId)
    {
        // Define the third-party API URL and the endpoint to fetch the team by ID
        $baseApiUrl = env('MEETING_API_BASE_URL');
        $apiEndpoint = $baseApiUrl . 'team-id/' . $teamId;

        try {
            // Make a GET request to the third-party API
            $response = Http::get($apiEndpoint);

            // Check if the request was successful
            if ($response->successful()) {
                // Extract the team name from the response
                $teamName = $response->json('name');

                if ($teamName) {
                    // Return the team name
                    return $teamName;
                } else {
                    // Return null if the name is not found
                    return null;
                }
            } else {
                // Return null if the API call was not successful
                return null;
            }
        } catch (\Exception $e) {
            // Return null if an exception occurred
            return null;
        }
    }
}

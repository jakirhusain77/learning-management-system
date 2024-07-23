<?php

namespace Modules\StudentBookACall\Transformers;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Helpers\TimezoneHelper;

class MeetingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request
     * @return array
     */
    public function toArray($request)
    {
        $meeting_duration = Carbon::parse($this->start_time)->diffInMinutes(Carbon::parse($this->end_time));
        $timezone = TimezoneHelper::getUserTimezone($request->userId);
        $isAbleToJoin = Carbon::parse($this->start_time)->isPast() ? "No" : "Yes";
        $teamId = $this->team_id;
          // Get the team title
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
            "event_status" => $this->event_status,
            "meeting_start_time" => Carbon::parse($this->start_time, 'UTC')->setTimezone($this->adminTimeZone)->format('Y-m-d H:i:s'),
            "meeting_end_time" => Carbon::parse($this->end_time, 'UTC')->setTimezone($this->adminTimeZone)->format('Y-m-d H:i:s'),
            "meeting_link" => $this->meeting_link,
            "meeting_duration" => $meeting_duration,
            "meeting_status" => $this->meeting_status,
            "student_feedback" => $this->student_comment,
            "team_id" => null,
            "team_title" => null,
            "timezone" =>  $timezone,
            "student_response" => $this->studentResponses ?? null,
            "instructor_feedback" => $this->instructor_comment,
            "feedback_status" => $this->instructor_comment ? "Yes" : "No",
            "isAbleToJoin" => $isAbleToJoin,
            "attendeeTimeZone" => $this->attendeeTimeZone,
            "adminTimeZone" => $this->adminTimeZone,
            "team_id" => $teamId ?? 1,
            "team_title" => $teamTitle,
            "team_type" => $teamType,
        ];
    }

    // public function getStudentresponse($request)
    // {
    //     $meetingApiBaseUrl = env('MEETING_API_BASE_URL');
    //     // Getting meeting_id directly from $this->meeting_id
    //     $meeting_id = $this->meeting_id;
    //     // Extract dateFrom and dateTo from the $request
    //     $dateFrom = $request->dateFrom;
    //     $dateTo = $request->dateTo;
    //     $studentResponse = Http::get($meetingApiBaseUrl . 'bookings/' . $meeting_id .  "&userId=" . $meeting_id . "&dateFrom=" . $dateFrom . "&dateTo=" . $dateTo);
    //     $studentResponse = $studentResponse->json();
    //     // Check if "responses" key exists in the returned JSON data

    //     $bookingQuestions = Http::get($meetingApiBaseUrl . 'event-types/' . $this->event_id);
    //     $bookingQuestions = $bookingQuestions->json();

    //     if (isset($studentResponse['booking']['responses']) && isset($bookingQuestions['event_type']['bookingFields'])) {
    //         $student_responses = $studentResponse['booking']['responses'];
    //         $booking_fields = $bookingQuestions['event_type']['bookingFields'];

    //         $combinedData = $this->combineBookingData($booking_fields, $student_responses);

    //         return $combinedData;
    //     } else {
    //         // Return null or handle the case where "responses" key is not found
    //         return null;
    //     }
    // }

    // public function combineBookingData($bookingFields, $responses)
    // {
    //     // Initialize the combined data array
    //     $combinedData = [];

    //     // Loop through each booking field
    //     foreach ($bookingFields as $field) {
    //         $fieldName = $field['name'];

    //         // Check if the field name exists in the responses data
    //         if (isset($responses[$fieldName])) {
    //             // Add the field data from bookingFields and the corresponding response value
    //             $combinedData[] = [
    //                 'field' => $field,
    //                 'response' => $responses[$fieldName]
    //             ];
    //         } else {
    //             // If the field name doesn't exist in responses, add only the bookingFields data
    //             $combinedData[] = [
    //                 'field' => $field,
    //                 'response' => null
    //             ];
    //         }
    //     }

    //     return $combinedData;
    // }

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

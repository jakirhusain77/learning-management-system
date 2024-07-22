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
        return [
            "event_id" => $this->event_id,
            'instructor_name' => $this->instructor->full_name,
            "meeting_id" => $this->meeting_id,
            "student_name" => $this->student->full_name,
            "student_email" => $this->student->email,
            "student_phone" => $this->student->phone,
            "meeting_title" => $this->meeting_title,
            "meeting_start_time" => $this->start_time,
            "meeting_end_time" => $this->end_time,
            "meeting_link" => $this->meeting_link,
            "meeting_duration" => $meeting_duration,
            "meeting_status" => $this->meeting_status,
            "team_id" => $teamId,
            "team_title" => $this->teamName($teamId),
            "student_feedback" => $this?->student_comment,
            "instructor_feedback" => $this?->instructor_comment,
            "timezone" =>  $timezone,
            "student_response" => $this->getStudentresponse($request),
            "instructor_feedback" => $this?->instructor_comment,
            "feedback_status" => $this->instructor_comment ? "Yes" : "No",
            "isAbleToJoin" => $isAbleToJoin,
            "attendeeTimeZone" => $this->attendeeTimeZone,
            "adminTimeZone" => $this->adminTimeZone
        ];
    }

    public function getStudentresponse($request)
    {
        $apiKey = env('API_KEY');
        $meetingApiBaseUrl = env('MEETING_API_BASE_URL');
        // Getting meeting_id directly from $this->meeting_id
        $meeting_id = $this->meeting_id;
        // Extract dateFrom and dateTo from the $request
        $dateFrom = $request->dateFrom;
        $dateTo = $request->dateTo;
        $studentResponse = Http::get($meetingApiBaseUrl . 'bookings/' . $meeting_id . '?apiKey=' . $apiKey . "&userId=" . $meeting_id . "&dateFrom=" . $dateFrom . "&dateTo=" . $dateTo);
        $studentResponse = $studentResponse->json();
        // Check if "responses" key exists in the returned JSON data

        $bookingQuestions = Http::get($meetingApiBaseUrl . 'event-types/' . $this->event_id . '?apiKey=' . $apiKey);
        $bookingQuestions = $bookingQuestions->json();

        if (isset($studentResponse['booking']['responses']) && isset($bookingQuestions['event_type']['bookingFields'])) {
            $student_responses = $studentResponse['booking']['responses'];
            $booking_fields = $bookingQuestions['event_type']['bookingFields'];

            $combinedData = $this->combineBookingData($booking_fields, $student_responses);

            return $combinedData;
        } else {
            // Return null or handle the case where "responses" key is not found
            return null;
        }
    }

    public function combineBookingData($bookingFields, $responses)
    {
        // Initialize the combined data array
        $combinedData = [];

        // Loop through each booking field
        foreach ($bookingFields as $field) {
            $fieldName = $field['name'];

            // Check if the field name exists in the responses data
            if (isset($responses[$fieldName])) {
                // Add the field data from bookingFields and the corresponding response value
                $combinedData[] = [
                    'field' => $field,
                    'response' => $responses[$fieldName]
                ];
            } else {
                // If the field name doesn't exist in responses, add only the bookingFields data
                $combinedData[] = [
                    'field' => $field,
                    'response' => null
                ];
            }
        }

        return $combinedData;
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

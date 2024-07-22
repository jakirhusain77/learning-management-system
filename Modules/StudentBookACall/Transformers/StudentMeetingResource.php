<?php

namespace Modules\StudentBookACall\Transformers;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Helpers\TimezoneHelper;

class StudentMeetingResource extends JsonResource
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
        $timezone = TimezoneHelper::getUserTimezone(Auth::user()->id);
        $teamId = $this->team_id;
          // Get the team title
        $teamTitle = $this->teamName($teamId) ?? "Class and Acadamic";

        // Determine the team type based on the team title
        $teamType = ($teamTitle === "Class and Acadamic") ? "course" : "Team Event";


        return [
            "meeting_id" => $this->meeting_id,
            "instructor_id" => $this->instructor->id,
            "instructor_name" => $this->instructor->full_name,
            "instructor_email" => $this->instructor->email,
            "instructor_phone" => $this->instructor->phone,
            "meeting_title" => $this->meeting_title,
            "meeting_link" => $this?->meeting_link,
            "meeting_description" => $this?->meeting_description,
            "meeting_start_time" => Carbon::parse($this->start_time, 'UTC')->setTimezone($this->attendeeTimeZone)->format("Y-m-d H:i:s"),
            "meeting_end_time" => Carbon::parse($this->end_time, 'UTC')->setTimezone($this->attendeeTimeZone)->format("Y-m-d H:i:s"),
            "meeting_date" => $this->meeting_date,
            "meeting_duration" => $meeting_duration,
            "meeting_status" => $this->meeting_status,
            "attendeeTimeZone" => $this->attendeeTimeZone,
            "adminTimeZone" => $this->adminTimeZone,
            "time_zone" =>  $timezone,
            "id" => $this->event_id,
            "start_time" => Carbon::parse($this->start_time, 'UTC')->setTimezone($this->attendeeTimeZone)->format("Y-m-d H:i:s"),
            "end_time" => Carbon::parse($this->end_time, 'UTC')->setTimezone($this->attendeeTimeZone)->format("Y-m-d H:i:s"),
            "student_feedback" => $this->student_comment,
            'feedback_status' => $this->student_comment ? "Yes" : "No",
            "student_response" => $this->getStudentresponse($request),
            "team_id" => $teamId ?? 1,
             "team_title" => $teamTitle,
            "team_type" => $teamType,
            "course_id" => $this->course?->id,
            "event__id" => $this->event_id,
            "course_name" => $this->course?->course_name,
            "event_status" => $this->event_status,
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
        $studentResponse = Http::get($meetingApiBaseUrl . 'bookings/' . $meeting_id . "?&userId=" . $meeting_id . "&dateFrom=" . $dateFrom . "&dateTo=" . $dateTo);
        $studentResponse = $studentResponse->json();
        // Check if "responses" key exists in the returned JSON data

        $bookingQuestions = Http::get($meetingApiBaseUrl . 'event-types/' . $this->event_id);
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

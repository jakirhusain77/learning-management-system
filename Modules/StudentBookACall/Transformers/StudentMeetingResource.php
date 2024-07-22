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

        // Fetch team details
        $teamDetails = $this->getTeamDetails($teamId);
        $teamTitle = $teamDetails ? $teamDetails['team_title'] : null;
        $teamType = $teamDetails ? $teamDetails['team_type'] : null;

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
            "team_id" => $teamId ?? null,
            "team_title" => $teamTitle,
            "team_type" => $teamType,
            "course_id" => $this->course_id ?? null,
            "course_name" => $this->course?->course_name,
            "event_status" => $this->event_status,
            "event_id" => $this->event_id,

        ];
    }

    public function getStudentresponse($request)
    {
        $apiKey = env('API_KEY');
        $meetingApiBaseUrl = env('MEETING_API_BASE_URL');
        $meeting_id = $this->meeting_id;
        $dateFrom = $request->dateFrom;
        $dateTo = $request->dateTo;

        $studentResponse = Http::get($meetingApiBaseUrl . 'bookings/' . $meeting_id . "?&userId=" . $meeting_id . "&dateFrom=" . $dateFrom . "&dateTo=" . $dateTo);
        $studentResponse = $studentResponse->json();

        $bookingQuestions = Http::get($meetingApiBaseUrl . 'event-types/' . $this->event_id);
        $bookingQuestions = $bookingQuestions->json();

        if (isset($studentResponse['booking']['responses']) && isset($bookingQuestions['event_type']['bookingFields'])) {
            $student_responses = $studentResponse['booking']['responses'];
            $booking_fields = $bookingQuestions['event_type']['bookingFields'];

            $combinedData = $this->combineBookingData($booking_fields, $student_responses);

            return $combinedData;
        } else {
            return null;
        }
    }

    public function combineBookingData($bookingFields, $responses)
    {
        $combinedData = [];

        foreach ($bookingFields as $field) {
            $fieldName = $field['name'];

            if (isset($responses[$fieldName])) {
                $combinedData[] = [
                    'field' => $field,
                    'response' => $responses[$fieldName]
                ];
            } else {
                $combinedData[] = [
                    'field' => $field,
                    'response' => null
                ];
            }
        }

        return $combinedData;
    }

    public function getTeamDetails($teamId)
    {
        $baseApiUrl = env('MEETING_API_BASE_URL');
        $apiEndpoint = $baseApiUrl . 'team-id/' . $teamId;

        try {
            $response = Http::get($apiEndpoint);

            if ($response->successful()) {
                $teamName = $response->json('name');

                if ($teamName) {
                    return $this->buildTeamDetails($teamName);
                } else {
                    return $this->buildTeamDetails('Class and Acadamic');
                }
            } else {
                return null;
            }
        } catch (\Exception $e) {
            return null;
        }
    }

    private function buildTeamDetails($teamName)
    {
        $teamType = ($teamName === 'Class and Acadamic') ? 'course' : 'Team Event';

        return [
            "team_title" => $teamName,
            "team_type" => $teamType,
        ];
    }

}

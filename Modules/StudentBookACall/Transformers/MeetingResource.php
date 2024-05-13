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
        return [
            "meeting_id" => $this->meeting_id,
            "student_name" => $this->student->full_name,
            "group_name" => null,
            "student_email" => $this->student->email,
            "student_phone" => $this->student->phone,
            "meeting_title" => $this->meeting_title,
            "meeting_start_time" => $this->start_time,
            "meeting_end_time" => $this->end_time,
            "meeting_link" => $this->event?->event_link,
            "meeting_duration" => $meeting_duration,
            "meeting_status" => $this->meeting_status,
            "time_zone" =>  $timezone,
            "instructor_feedback" => $this->instructor_comment,
            "feedback_status" => $this->instructor_comment ? "Yes" : "No",
            "student_response" => $this->getStudentresponse($request)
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

        $availabilityResponse = Http::get($meetingApiBaseUrl . 'bookings/' . $meeting_id . '?apiKey=' . $apiKey . "&userId=" . $meeting_id . "&dateFrom=" . $dateFrom . "&dateTo=" . $dateTo);
        $availability = $availabilityResponse->json();

        // Check if "responses" key exists in the returned JSON data
        if (isset($availability['booking']['responses'])) {
            // Wrap the response in an array before returning
            return [$availability['booking']['responses']];
        } else {
            // Return null or handle the case where "responses" key is not found
            return null;
        }
    }
}

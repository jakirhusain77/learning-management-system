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
        return [
            'id' => $this->id,
            'userId' => $this->userId,
            'organizationId' => $this->organizationId,
            'eventId' => $this->eventId,
            'scheduleId' => $this->scheduleId,
            'uuid' => $this->uuid,
            'title' => $this->title,
            'startTime' => $this->startTime,
            'endTime' => $this->endTime,
            'location' => $this->location,
            'status' => $this->status,
            'studentId' => $this->studentId,
            'instructor_id' => $this->instructor_id,
            'instructor_comment' => $this->instructor_comment,
            'cancelationReason' => $this->cancelationReason,
            'rejectionReason' => $this->rejectionReason,
            'isReschedule' => $this->isReschedule,
            'metadata' => $this->metadata,
            'responses' => $this->responses,
            'isRecorded' => $this->isRecorded,
            'meetingUrl' => $this->meetingUrl,
            'description' => $this->description,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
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
}

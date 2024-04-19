<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\StudentBookACall\Entities\BookACallUserEvent;
use Modules\StudentBookACall\Jobs\InsertBookACallUserEventJob;
use Modules\StudentBookACall\Transformers\SpecificUserEventResource;

trait MeetingBookingTrait
{
    public function createBooking(Request $request)
    {
        try {
            $apiKey = env('API_KEY');
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

            // Define the POST body
            $postData = [
                "eventTypeId" => 2323232,
                "start" => "2023-05-24T13:00:00.000Z",
                "end" => "2023-05-24T13:30:00.000Z",
                "responses" => [
                    [
                        "name" => "Rajdeep Rangra",
                        "email" => "hello@gmail.com",
                        "metadata" => [],
                        "location" => "Calcom HQ"
                    ]
                ],
                "timeZone" => "Europe/London",
                "language" => "en",
                "title" => "Debugging between Syed Ali Shahbaz and Hello Hello",
                "description" => null,
                "status" => "PENDING",
                "smsReminderNumber" => null
            ];

            $response = Http::withHeaders([
                // Add any custom headers if required
            ])->post($meetingApiBaseUrl . 'bookings?apiKey=' . $apiKey, $postData);

            // Log request headers if available
            if ($response->collect()->has('request')) {
                \Log::info('Request Headers: ' . json_encode($response->collect()['request']->headers()));
            } else {
                \Log::info('Request Headers: N/A');
            }

            if ($response->successful()) {
                // Request was successful
                $responseData = $response->json();
                // Check if 'event_type' key exists in the response
                if (isset($responseData['event_type'])) {
                    // $eventTypeData = $responseData['event_type'];
                    // InsertBookACallUserEventJob::dispatch($eventTypeData, $request->user_id);
                    return $responseData;
                } else {
                    // 'event_type' key not found in the response
                    \Log::error('Error: Missing "event_type" key in the response.');
                    return response()->json(['error' => 'Unexpected response from the server'], 500);
                }
            } else {
                // Request failed
                $errorCode = $response->status();
                $errorBody = $response->body();
                // Log response headers if available
                if ($response->collect()->has('headers')) {
                    \Log::info('Response Headers: ' . json_encode($response->collect()['headers']));
                } else {
                    \Log::info('Response Headers: N/A');
                }
                \Log::error('Error occurred while creating event. Response body: ' . $errorBody);
                return response()->json(['error' => 'Something went wrong'], $errorCode);
            }
        } catch (\Exception $e) {
            // Log any exceptions that occur
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }
}

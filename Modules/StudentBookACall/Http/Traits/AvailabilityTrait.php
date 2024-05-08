<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Entities\BookACallUserEvent;
use Modules\StudentBookACall\Jobs\InsertBookACallUserEventJob;
use Modules\StudentBookACall\Transformers\SpecificUserEventResource;

trait AvailabilityTrait
{

    public function createAvailability(Request $request)
    {
        try {

            $apiKey = env('API_KEY');
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

            // Make the POST request with the dynamically created booking fields
            $response = Http::post(
                $meetingApiBaseUrl . 'availabilities?apiKey=' . $apiKey,
                $request->all()
            );

            if ($response->successful()) {

                return response()->json([
                    'status' => 'success',
                    'data' => $response->json(),
                    'message' => 'Availability created successfully'
                ], 200);
            } else {
                // Request failed
                $errorCode = $response->status();
                $errorBody = $response->body();
                \Log::error('Error occurred while creating event. Response body: ' . $errorBody);
                return response()->json(['error' => 'Something went wrong'], $errorCode);
            }
        } catch (\Exception $e) {
            // Handle any exceptions
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }

    public function editAvailability(Request $request, $availabilityId)
    {
        $url = env('MEETING_API_BASE_URL') . 'availabilities/' . $availabilityId . '?apiKey=' . env('API_KEY');

        $payload = [
            "days" => $request->days,
            "startTime" => $request->startTime,
            "endTime" => $request->endTime
        ];

        try {
            $response = Http::patch($url, $payload);

            if ($response->successful()) {
                return response()->json([
                    'status' => 'success',
                    'data' => $response->json(),
                    'message' => 'Availability Updated successfully'
                ], 200);
            } else {
                return response()->json([
                    'message' => 'Failed to update event in the third-party API',
                    'status' => $response->status(),
                    'response' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while updating event',
                'status' => 500,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

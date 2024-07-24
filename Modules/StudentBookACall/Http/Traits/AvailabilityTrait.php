<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallUserAvailability;
use Modules\StudentBookACall\Entities\BookACallUserEvent;

trait AvailabilityTrait
{
    public function getUserAvailability(Request $request,$userId)
    {
     try {
            $meetingId = User::where('id',$userId)->value('meeting_id');
              // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Build the full API endpoint URL with query parameters
            $searchQuery = $request->query('search');

            $apiEndpoint = "{$baseApiUrl}availability/{$meetingId}?search=" . urlencode($searchQuery);

            // Send the GET request
            $response = Http::get($apiEndpoint);


            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();
                return response()->json($responseData, 200);

            } else {
                \Log::error("Failed to fetch data: " . $response->body());
                return response()->json(['message' => 'Failed to fetch data.'], $response->status());
            }
        } catch (\Exception $e) {
            \Log::error("Error fetching data: " . $e->getMessage());
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function calculateAvailabilityRangeForCursor($rows, $userId)
    {
        $totalRecordsCount = BookACallUserAvailability::where('user_id', $userId)
            ->where('schedule_deleted', BookACallUserAvailability::SCHEDULE_ACTIVATED)
            ->count();

        return [
            'total' => $totalRecordsCount,
        ];
    }


   public function createAvailability(Request $request)
    {
        try {
            // Extract payload from request
            $payload = $request->all();

            // Get the userId from the payload
            $userId = $payload['userId'] ?? null;
            if (!$userId) {
                return response()->json([
                    'status' => 'error',
                    'data' => null,
                    'message' => 'User ID is required in the payload.'
                ], 400);
            }

            // Fetch the meeting_id from the database
            $meetingId = User::where('id', $userId)->value('meeting_id');
            if (!$meetingId) {
                return response()->json([
                    'status' => 'success',
                    'data' => [],
                    'message' => 'You are not registered in the Scheduling App yet.'
                ], 200);
            }

            // Replace userId in the payload with meeting_id
            $payload['userId'] = $meetingId;

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL
            $apiEndpoint = rtrim($baseApiUrl, '/') . '/availabilities';

            // Log the payload for debugging
            \Log::info('Transformed Payload:', $payload);

            // Send the POST request
            $response = Http::post($apiEndpoint, $payload);

            // Log the status code
            \Log::info('API Status Code:', [$response->status()]);

            // Log the API response body for debugging
            \Log::info('API Response Body:', [$response->json()]);

            // Handle the response
            if ($response->successful()) {
                return response()->json([
                    'status' => 'success',
                    'data' => $response->json(),
                    'message' => 'Availability created successfully!'
                ], 200);
            } else {
                $errorMessage = $response->json()['message'] ?? 'Failed to insert data.';
                return response()->json([
                    'status' => 'error',
                    'data' => $response->json(),
                    'message' => $errorMessage
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Log the exception for debugging
            \Log::error('Error:', [$e->getMessage()]);
            return response()->json([
                'status' => 'error',
                'data' => null,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * function to edit Availability
     */
    public function editAvailability(Request $request, $scheduleId)
    {
        try {
            // Extract payload from request
            $payload = $request->all();

            // Retrieve the meeting_id from your User table using the provided userId
            $meetingId = User::where('id', $request->userId)->value('meeting_id');

            // Replace the userId in the payload with the retrieved meeting_id
            $payload['userId'] = $meetingId;


            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for update
            $apiEndpoint = $baseApiUrl . 'availabilities/' . $scheduleId;

            // Send the PUT request (assuming the endpoint supports PUT for updates)
            $response = Http::put($apiEndpoint, $payload);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();
                return $responseData;
            } else {
                return response()->json(['message' => 'Failed to update data.'], 500);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }


    public function createDuplicateAvailability(Request $request, $scheduleId)
    {
        try {
            // Prepare the payload
            $payload = $request->all();

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL
            $apiEndpoint = rtrim($baseApiUrl, '/') . '/copy-availability/' . $scheduleId;

            // Send the POST request with the payload
            $response = Http::post($apiEndpoint, $payload);

            // Handle the response

            if ($response->successful()) {
                  return response()->json([
                    'status' => 'success',
                    'message' => 'Availability records duplicated successfully'
                ], 200);
            } else {
                return response()->json(['message' => 'Failed to insert data.', 'error' => $response->body()], $response->status());
            }
        } catch (\Exception $e) {
            // Log the exception
            \Log::error('Error occurred', ['message' => $e->getMessage()]);
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * delete availability of specific User Availability.
     *
     * @return void
     */

    public function deleteAvailability($scheduleId)
    {

        try {
                // Get the base URL from .env file or configuration
                $baseApiUrl = env('MEETING_API_BASE_URL');
                    $baseApiUrl = env('MEETING_API_BASE_URL');

                // Build the full API endpoint URL with query parameters\

                  $apiEndpoint = $baseApiUrl . 'availabilities/'.$scheduleId;

                \Log::info("Deleting URL: " . $apiEndpoint);

                // Send the DELETE request
                $response = Http::delete($apiEndpoint);

                // Handle the response
                if ($response->successful()) {
                    return response()->json(['message' => 'Availability deleted successfully'], 200);
                } else {
                    \Log::error("Failed to delete data: " . $response->body());
                    return response()->json(['message' => 'Failed to delete availability.'], $response->status());
                }
            } catch (\Exception $e) {
                \Log::error("Error deleting availability: " . $e->getMessage());
                return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
            }
    }

    /**
     * Availabilities availability of specific User.
     *
     * @return void
     */
    public function myAvailability(Request $request)
    {
        try {
            $userId = Auth::id();
            $meetingId = User::where('id', $userId)->value('meeting_id');

            if (!$meetingId) {
                return response()->json([
                    'status' => 'success',
                    'data' => [],
                    'message' => 'You are not registered in the Scheduling App yet.'
                ], 200);
            }

            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Build the full API endpoint URL with query parameters
            $searchQuery = $request->query('search');
            $apiEndpoint = "{$baseApiUrl}availability/{$meetingId}?search=" . urlencode($searchQuery);

            // Send the GET request
            $response = Http::get($apiEndpoint);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();
                return response()->json($responseData, 200);
            } else {
                \Log::error("Failed to fetch data. Status: " . $response->status() . " Body: " . $response->body());
                return response()->json(['message' => 'Failed to fetch data.'], $response->status());
            }
        } catch (\Exception $e) {
            \Log::error("Error fetching data: " . $e->getMessage());
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function eventAvailability()
    {
        try {
            $userId = Auth::id();
            $meetingId = User::where('id', $userId)->value('meeting_id');

            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Build the full API endpoint URL with query parameters
            $apiEndpoint = "{$baseApiUrl}event-availability/{$meetingId}";

            \Log::info("Requesting URL: " . $apiEndpoint);

            // Send the GET request
            $response = Http::get($apiEndpoint);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();
                return response()->json($responseData, 200);
            } else {
                \Log::error("Failed to fetch data. Status: " . $response->status() . " Body: " . $response->body());
                return response()->json(['message' => 'Failed to fetch data.'], $response->status());
            }
        } catch (\Exception $e) {
            \Log::error("Error fetching data: " . $e->getMessage());
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }




}

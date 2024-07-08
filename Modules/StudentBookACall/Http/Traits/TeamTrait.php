<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

trait TeamTrait
{
    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->teamRepository->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->teamRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->teamRepository->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

    public function teamFilterList()
    {

     try {

            $baseApiUrl = env('MEETING_API_BASE_URL');

            $apiEndpoint = "{$baseApiUrl}team-filter";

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

    public function getUrlWithTokenAndUserId()
    {
         try {
            // Fetch the user from the database based on meeting_id
            $user = User::where('meeting_id', $meetingId)->first();

            // Check if user exists
            if (!$user) {
                return response()->json(['message' => 'User not found.'], 404);
            }

            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Build the full API endpoint URL with the meeting ID
            $apiEndpoint = "{$baseApiUrl}users/{$meetingId}";

            // Send the GET request to fetch user data from the third-party API
            $response = Http::get($apiEndpoint);

            // Handle the response from the third-party API
            if ($response->successful()) {
                // Merge the third-party API response with local user data
                $userData = array_merge($user->toArray(), $response->json());

                // Return the combined user data
                return response()->json(['data' => $userData, 'message' => 'User fetched successfully.'], 200);
            } else {
                // Log error if request was not successful
                Log::error("Failed to fetch user data: " . $response->body());

                // Return error response
                return response()->json(['message' => 'Failed to fetch user data.'], $response->status());
            }
        } catch (\Exception $e) {
            // Log any exceptions that occur during the request
            Log::error("Error fetching user data: " . $e->getMessage());

            // Return error response
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Api to store Default Team
     * @param \Illuminate\Http\Request $request
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function storeDefaultTeam(Request $request)
    {
     try {
        // Get the base URL from .env file or configuration
        $baseApiUrl = env('MEETING_API_BASE_URL');

        // Retrieve the authenticated user's ID
        $userId = Auth::id();

        // Retrieve the meeting_id corresponding to the authenticated user
        $meeting_id = User::where('id', $userId)->value('meeting_id');
        if (!$meeting_id) {
            return response()->json([
                'message' => 'Meeting ID not found for the user.'
            ], 404);
        }

        // Get the team IDs from the request
        $teamIds = $request->input('team_ids', []);

        // Fetch existing default teams for the user from the third-party API
        $apiGetEndpoint = "{$baseApiUrl}default-team?user_id={$meeting_id}";
        $existingResponse = Http::get($apiGetEndpoint);

        if ($existingResponse->successful()) {
            $existingData = $existingResponse->json();
            $existingTeamIds = collect($existingData)
                ->pluck('subject_ids')
                ->flatten()
                ->map(function($item) {
                    return (int) $item; // Convert to integer
                })
                ->toArray();
        } else {
            $existingTeamIds = [];
        }

        // Filter out the team IDs that already exist
        $newTeamIds = array_diff($teamIds, $existingTeamIds);

        if (empty($newTeamIds)) {
            return response()->json([
                'message' => 'No new teams to add.'
            ], 200);
        }

        // Prepare payload with new team IDs to send to the third-party API
        $payload = [
            'userId' => $meeting_id,
            'subject_type' => Team::class,
            'team_ids' => $newTeamIds // Ensure the key matches the API expectation
        ];

        // Build the full API endpoint URL for creating a team
        $apiPostEndpoint = "{$baseApiUrl}default-team";

        // Send the POST request with the payload
        $response = Http::post($apiPostEndpoint, $payload);

        // Handle the response
        if ($response->successful()) {
            $responseData = $response->json(); // Extract the response data from the API response

            // Optionally, log the API response data
            \Log::info('API response:', ['data' => $responseData]);

            return response()->json([
                'status' => 'success',
                'message' => 'Default team created successfully.',
                'data' => $responseData
            ], 201);
        } else {
            // Handle unsuccessful response
            $errorCode = $response->status();
            $errorBody = $response->body();
            \Log::error('Error occurred while creating team. Response body: ' . $errorBody);

            // Return error response with appropriate status code
            return response()->json([
                'message' => 'Failed to create default team.',
                'error' => $errorBody  // You can adjust this to provide more specific error details if needed
            ], $errorCode);
        }
    } catch (\Exception $e) {
        // Handle exceptions
        \Log::error('Exception occurred: ' . $e->getMessage());
        return response()->json([
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
    }

    /**
     * Api For Get Default Team
     * @param \Illuminate\Http\Request $request
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function getDefaultTeam(Request $request)
    {
        try {
            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Retrieve the authenticated user's ID
            $userId = Auth::id() ?? 1;

            // Retrieve the meeting_id corresponding to the authenticated user
            $meeting_id = User::where('id', $userId)->value('meeting_id');
            if (!$meeting_id) {
                return response()->json([
                    'message' => 'Meeting ID not found for the user.'
                ], 404);
            }

            // Build the full API endpoint URL for retrieving the default team with meeting_id as userId
            $apiEndpoint = "{$baseApiUrl}default-team";

            // Send the GET request to the third-party API with meeting_id as userId
            $response = Http::get($apiEndpoint, ['userId' => $meeting_id]);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json(); // Extract the response data from the API response

                // Optionally, log the API response data
                \Log::info('API response:', ['data' => $responseData]);

                return $responseData;
            } else {
                // Handle unsuccessful response
                $errorCode = $response->status();
                $errorBody = $response->body();
                \Log::error('Error occurred while retrieving default team. Response body: ' . $errorBody);

                // Return error response with appropriate status code
                return response()->json([
                    'message' => 'Failed to retrieve default team.',
                    'error' => $errorBody  // You can adjust this to provide more specific error details if needed
                ], $errorCode);
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }


    /**
     * api for Delete Default Team
     */

    public function deleteDefaultTeam()
    {
        try {
            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Retrieve the authenticated user's ID
            $userId = Auth::id() ?? 1;

            // Retrieve the meeting_id corresponding to the authenticated user
            $meeting_id = User::where('id', $userId)->value('meeting_id');
            if (!$meeting_id) {
                return response()->json([
                    'message' => 'Meeting ID not found for the user.'
                ], 404);
            }

            // Build the full API endpoint URL for deleting the default team
            $apiEndpoint = "{$baseApiUrl}default-team";

            // Send the DELETE request to the third-party API with the meeting_id as userId
            $response = Http::delete($apiEndpoint, ['json' => ['userId' => $meeting_id]]);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json(); // Extract the response data from the API response

                // Optionally, log the API response data
                \Log::info('API response:', ['data' => $responseData]);

                return response()->json([
                    'status' => 'success',
                    'message' => 'Default team deleted successfully.',
                    'data' => $responseData
                ], 200);
            } else {
                // Handle unsuccessful response
                $errorCode = $response->status();
                $errorBody = $response->body();
                \Log::error('Error occurred while deleting default team. Response body: ' . $errorBody);

                // Return error response with appropriate status code
                return response()->json([
                    'message' => 'Failed to delete default team.',
                    'error' => $errorBody  // You can adjust this to provide more specific error details if needed
                ], $errorCode);
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }


    

}

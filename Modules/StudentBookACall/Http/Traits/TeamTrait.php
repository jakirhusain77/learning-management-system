<?php

namespace Modules\StudentBookACall\Http\Traits;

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
}

<?php

namespace Modules\StudentBookACall\Http\Traits;

use Illuminate\Support\Facades\Http;

use App\Models\User;
use Carbon\Carbon;
use Dotenv\Exception\ValidationException;
use Exception;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Modules\StudentBookACall\Entities\BookACallMeeting;

trait EventsTrait
{
    public function createInstructorEvent($request)
    {
        try {
            // Retrieve the meeting_id from the User model based on the provided id
            $userId = User::where('id', $request->userId)->value('meeting_id');
            // Check if meeting_id is retrieved correctly
            if (!$userId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User meeting ID not found'
                ], 404);
            }

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for event creation
            $apiEndpoint = $baseApiUrl . 'event-types';

            // Define the payload based on the request input and replace userId with meeting_id
            $payload = $request->all();

            $payload['userId'] = $userId;  // Ensure meeting_id is sent as userId

            // Send the POST request to the third-party API
            $response = Http::post($apiEndpoint, $payload);
       ;
            if ($response->successful()) {

                 User::where('id',$request->userId)->update([
                        'has_event' => User::HAS_EVENT
                ]);

                return  $response->json();
            } else {
                // Handle API error response
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to create event',
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Error occurred while creating event', ['message' => $e->getMessage()]);
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create event',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function userEvent(Request $request, $userId)
    {
        try {
                // Retrieve the meeting_id from the User model based on the provided id
                $meetingId = User::where('id', $userId)->value('meeting_id');

                // Check if meeting_id is retrieved correctly
                if (!$meetingId) {
                    return response()->json([
                        'message' => 'User meeting ID not found'
                    ], 404);
                }

                // Get the base URL from .env file
                $baseApiUrl = env('MEETING_API_BASE_URL');

                // Append the endpoint to the base URL for event creation
                $apiEndpoint = $baseApiUrl . 'event-types';

                // Define the payload based on the request input and replace userId with meeting_id
                $payload = $request->all();
                $payload['userId'] = $meetingId;  // Ensure meeting_id is sent as userId

                // Send the POST request to the third-party API
                $response = Http::post($apiEndpoint, $payload);

                if ($response->successful()) {
                    User::where('id',$request->userId)->update([
                        'has_event' => User::HAS_EVENT
                    ]);
                    // Extract response data
                    $responseData = $response->json();

                    // Return success response with the required format
                    return $responseData;
                } else {
                    // Handle API error response
                    return response()->json([
                        'message' => 'Failed to create event',
                        'error' => $response->body()
                    ], $response->status());
                }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Error occurred while creating event', ['message' => $e->getMessage()]);
            return response()->json([
                'message' => 'Failed to create event',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Event to get MyEvent
     * @param \Illuminate\Http\Request $request
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function myEvents(Request $request)
    {
        $userId = Auth::id();

        $meetingId = User::where('id', $userId)->value('meeting_id');

        if (!$meetingId) {
            return response()->json([
                'status' => 'success',
                'data' => [],
                'message' => 'You are not registered in the Scheduling App yet.'
            ], 200);
        }
        try {

            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Extract search query from request
            $searchQuery = $request->query('search');

            // Append the endpoint to the base URL for event types
            $apiEndpoint = $baseApiUrl . 'admin-event-view/' . $meetingId;

            // Add search query parameter if provided
            if ($searchQuery) {
                // URL encode the search query
                $encodedQuery = urlencode($searchQuery);
                $apiEndpoint .= "?search={$encodedQuery}";
            }

            // Make a request to the third-party API
            $response = Http::get($apiEndpoint);

            if ($response->successful()) {
                // Parse events from the API response
                $events = $response->json()['data']; // Adjust based on API response structure

                // Initialize pagination details
                $pagination = [
                    'links' => [
                        'first' => null,
                        'last' => null,
                        'prev' => null,
                        'next' => null
                    ],
                    'meta' => [
                        'path' => url()->current(),
                        'per_page' => 15,
                        'total events' => count($events),
                        'range' => [
                            'from' => 1,
                            'to' => count($events),
                            'total' => count($events)
                        ]
                    ]
                ];

                // Return events and pagination details as JSON response
                return response()->json([
                    'data' => $events,
                    'links' => $pagination['links'],
                    'meta' => $pagination['meta'],
                    'message' => "Events Fetched Successfully"
                ], 200);
            } else {
                // Handle API error response
                return response()->json([
                    'message' => 'Failed to fetch events.',
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {

            return response()->json([
                'message' => 'Failed to fetch events.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    /**
     * Edit User Event
     * @param \Illuminate\Http\Request $request
     * @param mixed $eventId
     * @return mixed
     */
    public function editEventType(Request $request, $eventId)
    {
          try {
            // Extract payload from request
            $payload = $request->all();

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for update
            $apiEndpoint = $baseApiUrl . 'event-types/' . $eventId;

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

    /**
     * function to remove Specifice Event
     */

    public function removeSpecificEvent($eventId)
    {
        try {
            $baseApiUrl = env('MEETING_API_BASE_URL');
            $deleteApiEndpoint = $baseApiUrl . 'event-types/' . $eventId;

            $eventCountApiEndpoint = $baseApiUrl . 'event-count/' . $eventId;
            $countResponse = Http::get($eventCountApiEndpoint);

            // Send the DELETE request
            $deleteResponse = Http::delete($deleteApiEndpoint);

            if ($deleteResponse->successful()) {
                // Retrieve and delete related bookings
                $eventBookings = BookACallMeeting::where('event_id', $eventId)
                   ->where('start_time', '>', Carbon::now('UTC'))->get();
                foreach ($eventBookings as $eventBooking) {

                    $eventBooking->update([
                        'meeting_status' => 'CANCELLED'
                    ]); // Assuming this deletes the booking record
                }

                \Log::info("Event {$eventId} deleted successfully.");

                // Call the API to get the event count for the user


                if ($countResponse->successful()) {
                    $eventCountData = $countResponse->json()['data'];
                    $eventCount = $eventCountData['count'];
                    $userId = $eventCountData['userId'];

                    // Update the has_event column based on event count
                    User::where('meeting_id', $userId)->update(['has_event' => $eventCount == 1 ? 0 : 1]);

                    return response()->json([
                        'status' => 'success',
                        'message' => 'Event deleted successfully.'
                    ], 200);
                } else {
                    \Log::error("Failed to get event count: " . $countResponse->body());
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Event deleted successfully, but failed to retrieve event count.'
                    ], 200); // Adjust status code if necessary
                }
            } else {
                \Log::error("Failed to delete event: " . $deleteResponse->body());
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to remove the event.'
                ], 500);
            }
        } catch (\Exception $e) {
            \Log::error("Error deleting event: " . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while processing the request.'
            ], 500);
        }
    }



    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->eventRepository->allWithSearchWithOutPaginationCount();
        $from = 1;
        $to = min($totalRecordsCount, $rows);

        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }

            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->eventRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                $from = $totalBeforeCursor + 1;
                $to = min($totalRecordsCount, $rows + $totalBeforeCursor);
            } else {
                $totalAfterCursor = $this->eventRepository->allWithSearchCountWithPreviousPageCursor(
                    $cursor->id,
                    ['*']
                );
                $from = $totalRecordsCount - ($rows + $totalAfterCursor - 1);
                $to = $totalRecordsCount - $totalAfterCursor;
            }
        }

        return [
            'from' => $from,
            'to' => $to,
            'total' => $totalRecordsCount
        ];
    }

    /**
     * function to create Event List
     */
    public function createTeamEvent(Request $request)
    {
        try {
                $meetingId = User::where('id', $request->userId)->value('meeting_id');
                  // Check if meeting_id is retrieved correctly
            if (!$meetingId) {
                return response()->json([
                    'message' => 'User meeting ID not found'
                ], 404);
            }
            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for event creation
            $apiEndpoint = $baseApiUrl . 'team-event';

            // Define the payload based on the request input and replace userId with meeting_id
            $payload = $request->all();
             $payload['userId'] = $meetingId;

            // Send the POST request to the third-party API
            $response = Http::post($apiEndpoint, $payload);

            if ($response->successful()) {
                // Extract response data
                $responseData = $response->json();

                // Return success response with the required format
                return $responseData;
            } else {
                // Handle API error response
                return response()->json([
                    'message' => 'Failed to create event',
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Error occurred while creating event', ['message' => $e->getMessage()]);
            return response()->json([
                'message' => 'Failed to create event',
                'error' => $e->getMessage()
            ], 500);
        }
    }

      /**
     * Edit Team Event
     * @param \Illuminate\Http\Request $request
     * @param mixed $eventId
     * @return mixed
     */
    public function editTeamEvent(Request $request, $eventId)
    {
          try {
            // Extract payload from request
            $payload = $request->all();

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for update
            $apiEndpoint = $baseApiUrl . 'update-event/' . $eventId;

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


     /**
     * Event to get TeamEvent
     * @param \Illuminate\Http\Request $request
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function teamEvents(Request $request, $teamId)
    {
        try {
            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Extract search query from request
            $searchQuery = $request->query('search');

            // Append the endpoint to the base URL for event types
            $apiEndpoint = "{$baseApiUrl}team-event/{$teamId}";

            // Add search query parameter if provided
            if ($searchQuery) {
                // URL encode the search query
                $encodedQuery = urlencode($searchQuery);
                $apiEndpoint .= "?search={$encodedQuery}";
            }

            // Make a request to the third-party API
            $response = Http::get($apiEndpoint);

            if ($response->successful()) {
                // Parse events from the API response
                $events = $response->json()['data']; // Adjust based on API response structure

                // Initialize pagination details
                $pagination = [
                    'links' => [
                        'first' => null,
                        'last' => null,
                        'prev' => null,
                        'next' => null
                    ],
                    'meta' => [
                        'path' => url()->current(),
                        'per_page' => 15,
                        'total_events' => count($events),
                        'range' => [
                            'from' => 1,
                            'to' => count($events),
                            'total' => count($events)
                        ]
                    ]
                ];

                // Check if events array is not empty to avoid undefined array key error
                $teamTitle = count($events) > 0 ? $events[0]['team_title'] : null;

                // Return events and pagination details as JSON response
                return response()->json([
                    'team_type' => 'Team Event',
                    'team_title' => $teamTitle,
                    'data' => $events,
                    'links' => $pagination['links'],
                    'meta' => $pagination['meta'],
                    'message' => "Events Fetched Successfully"
                ], 200);
            } else {
                // Handle API error response
                return response()->json([
                    'message' => 'Failed to fetch events.',
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Error occurred while fetching events', ['message' => $e->getMessage()]);
            return response()->json([
                'message' => 'Failed to fetch events.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function loginToBookACall(Request $request)
    {
        $request->validate(['token' => 'required|string']);

        // write the logic to validate the JWT token
        try {
            $token = JWT::decode($request->token, env('JWT_TOKEN_PUBLIC_KEY'), [
                'RS256'
            ]);
        } catch (Exception $e) {
            return apiResponse('', 'Invalid Token', 'error', 401);
        }

        // check that the token has email and full_name
        if (
            !isset($token->email) ||
            !isset($token->iss) ||
            !isset($token->exp) ||
            !isset($token->iat)
        ) {
            return apiResponse('', 'Invalid Token', 'error', 401);
        }

        // check that the token has not expired
        if (time() > $token->exp) {
            return apiResponse('', 'Invalid Token', 'error', 401);
        }

        // check that the iss matches our expected value
        if ($token->iss !== env('JWT_TOKEN_EDMINGLE_ISSUER')) {
            return apiResponse('', 'Invalid Token', 'error', 401);
        }

        $student = User::query()
            ->where('email', $token->email)
            ->first();

        // check if student exists
        if (is_null($student)) {
            return apiResponse('', 'Invalid Token', 'error', 401);
        }

        // vanillaForumAuthentication($student, uniqid('oas', true));

        $student->update(['last_login' => now()]);

        return response()->json([
            'status' => 'success',
            'message' => 'edmingles SSO verified',
            'data' => [
                'token' => $student->createToken($student->full_name)
                    ->plainTextToken,
                'addressRequired' => is_null($student->address) ? 'Y' : 'N',
                'lms' => $student?->lms_id ? 'Y' : 'N',
                'enrollmentDataRequired' => $student->enrollment_form_filled_at
                    ? 'N'
                    : 'Y',
                'profileImage' =>
                $student?->image ??
                    'https://assignment-portal-uat.s3.ap-south-1.amazonaws.com/system/student/profile/profile.png',
                'userInfo' => [
                    'name' => $student->full_name,
                    'email' => $student->email,
                    'phone' => $student->phone
                ]
            ]
        ]);


    }
}

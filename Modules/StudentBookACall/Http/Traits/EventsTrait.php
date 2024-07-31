<?php

namespace Modules\StudentBookACall\Http\Traits;

use Illuminate\Support\Facades\Http;

use App\Models\User;
use Carbon\Carbon;
use Dotenv\Exception\ValidationException;
use Exception;
use Facade\FlareClient\Http\Client;
use Firebase\JWT\JWT;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Modules\StudentBookACall\Entities\BookACallMeeting;

trait EventsTrait
{
    public $errMsg = 'User meeting ID not found';
    public $creationFailMsg = 'Failed to create event';
    public $errorLog = 'Error occurred while creating event';
    public $fetchEventErr = 'Failed to fetch events.';

    public function createInstructorEvent($request)
    {
        try {
            // Retrieve the meeting_id from the User model based on the provided id
            $userId = User::where('id', $request->userId)->value('meeting_id');
            // Check if meeting_id is retrieved correctly
            if (!$userId) {
                return response()->json([
                    'status' => 'error',
                    'message' => $this->errMsg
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
            $response = Http::post($apiEndpoint, $payload);;
            if ($response->successful()) {

                User::where('id', $request->userId)->update([
                    'has_event' => User::HAS_EVENT
                ]);

                return  $response->json();
            } else {
                // Handle API error response
                return response()->json([
                    'status' => 'error',
                    'message' => $this->creationFailMsg,
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error($this->errorLog, ['message' => $e->getMessage()]);
            return response()->json([
                'status' => 'error',
                'message' => $this->creationFailMsg,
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
                User::where('id', $request->userId)->update([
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
            \Log::error($this->errorLog, ['message' => $e->getMessage()]);
            return response()->json([
                'message' => $this->creationFailMsg,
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
                'message' => $this->fetchEventErr,
                'error' => $response->body()
            ], $response->status());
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
                return $response->json();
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
                    'message' => $this->errMsg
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
                return $response->json();
            } else {
                // Handle API error response
                return response()->json([
                    'message' => $this->creationFailMsg,
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error($this->errorLog, ['message' => $e->getMessage()]);
            return response()->json([
                'message' => $this->creationFailMsg,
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
                return $response->json();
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
                $events = $response->json()['data'];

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

    // public function loginToBookACall(Request $request): JsonResponse
    // {
    //     $request->validate(['token' => 'required|string']);

    //     $user = User::query()
    //         ->where('tmp_verification_token', $request->input('token'))
    //         ->first();

    //     if (
    //         is_null($user) ||
    //         is_null($user?->tmp_verification_token_expire_at) ||
    //         $user?->tmp_verification_token_expire_at->lt(now())
    //     ) {
    //         return response()->json(
    //             ['status' => 'error', 'message' => 'SSO Failed'],
    //             401
    //         );
    //     }
    //     $addressRequired = (

    //         empty($user->phone)

    //     ) ? 'Y' : 'N';

    //     return response()->json([
    //         'status' => 'success',
    //         'message' => 'SSO verified',
    //         'data' => [
    //             'token' => $user->createToken($user->full_name)
    //                 ->plainTextToken,
    //             'addressRequired' => $addressRequired,
    //             'lms' => $user?->lms_id ? 'Y' : 'N',
    //             'enrollmentDataRequired' => $user->enrollment_form_filled_at
    //                 ? 'N'
    //                 : 'Y',
    //             'profileImage' =>
    //             $user?->image ??
    //                 'https://assignment-portal-uat.s3.ap-south-1.amazonaws.com/system/student/profile/profile.png',
    //             'userInfo' => [
    //                 'name' => $user->full_name,
    //                 'email' => $user->email,
    //                 'phone' => $user->phone
    //             ]
    //         ]
    //     ]);
    // }

    protected function loginToBookACall(User $user)
    {

        $issuedAt = time();
        $expire = $issuedAt + 36000; //Plus 2 minutes of issuing the token
        //Generate key
        $payload = [
            'iss' => 'Online JWT Builder',
            'iat' => $issuedAt,
            'exp' => $expire,
            'first_name' => auth()->user()->first_name,
            'last_name' => auth()->user()->last_name,
            'email' => auth()->user()->email,
            'meeting_id' => auth()->user()->meeting_id,
            'permission' => auth()->user()->permission,
            'channel_id' => 1,
        ];
        $token = [
            'key' => JWT::encode($payload, env('LMS_SECRET'))
        ];
        return $token;
        // return JWT::encode($payload, "ei2CwkRWxSz7P1vHr9OdI4p8VNfnYut3");

    }

}

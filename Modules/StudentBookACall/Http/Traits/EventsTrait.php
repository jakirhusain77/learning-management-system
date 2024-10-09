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
use Modules\Permission\Entities\Permission;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Entities\Team;

trait EventsTrait
{
    public $errMsg = 'User meeting ID not found';
    public $creationFailMsg = 'Failed to create event';
    public $errorLog = 'Error occurred while creating event';
    public $fetchEventErr = 'Failed to fetch events.';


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
            $apiEndpoint = "{$baseApiUrl}team-student-event/{$teamId}";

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


    protected function loginToBookACall(User $user)
    {
        dd("Hello");
        return "Hello";
        // Define specific permissions
        $specifiedPermissions = [
            "Schedule_My_Meeting_Managment" => [
                "Meeting",
                "my_events",
                "my_availability",
                "my_team",
                "manage_calander"
            ],
            "Schedule_Meeting_Managment" => [
                "user_list",
                "manage_team"
            ],
            "meeting_report" => [
                "Report"
            ]
        ];

        $responsePermissions = [];

        // Check user permissions
        foreach ($specifiedPermissions as $key => $permissions) {
            $userHasPermission = false;
            foreach ($permissions as $permission) {
                if ($user->can($permission)) {
                    $userHasPermission = true;
                    break;
                }
            }
            if ($userHasPermission) {
                $responsePermissions[$key] = $permissions;
            }
        }


        if (is_null(auth()->user()->meeting_id) || auth()->user()->meeting_status != 'Completed') {
            unset($responsePermissions['Schedule_My_Meeting_Managment']);
        }

        if (is_null(auth()->user()->meeting_id) || auth()->user()->meeting_status != 'Completed') {
            unset($responsePermissions['meeting_report']);
        }


        $issuedAt = time();
        $expire = $issuedAt + 36000;

        // Generate key
        $payload = [
            'iss' => 'Online JWT Builder',
            'iat' => $issuedAt,
            'exp' => $expire,
            'first_name' => auth()->user()->first_name,
            'last_name' => auth()->user()->last_name,
            'email' => auth()->user()->email,
            'super_admin_id' => auth()->user()->id,
            'meeting_id' => auth()->user()->meeting_id,
            'permission' => $responsePermissions,
            'channel_id' => 1,
        ];

        $token = [
            'key' => JWT::encode($payload, env('LMS_SECRET'))
        ];

        return $token;
    }
}

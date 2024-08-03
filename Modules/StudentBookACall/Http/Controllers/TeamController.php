<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\StudentBookACall\Transformers\TeamResource;
use Modules\StudentBookACall\Http\Traits\TeamTrait;
use Modules\StudentBookACall\Repositories\Interfaces\TeamsRepositoryInterface;
use Modules\StudentBookACall\Entities\Team;
use Illuminate\Support\Facades\Auth;
use Modules\StudentBookACall\Jobs\TeamCsvExportJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Models\User;
use Carbon\Carbon;
use Modules\StudentBookACall\Emails\InviteTeamMember;
use Illuminate\Support\Facades\Mail;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Repositories\Interfaces\StudentTeamRepositoryInterface;
use Modules\StudentBookACall\Transformers\NewTeamResource;
class TeamController extends Controller
{
    use TeamTrait;
    public function __construct(
        protected TeamsRepositoryInterface $teamRepository,
        protected StudentTeamRepositoryInterface $studentTeamRepository,

    ) {
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */


    public function index(Request $request)
    {
        try {
            // Get the number of rows per page from the query parameter or default to 15
            $rows = $request->query('rows', 15);

            // Get the search term and channel_id from the query parameters
            $searchTerm = $request->query('search');
            $channelId = 1; // Get the channel_id from the request

            // Base URL for the third-party API
            $baseApiUrl = env('BOOK_A_CALL_API');
            $apiEndpoint = "{$baseApiUrl}teams-list";

            // Prepare query parameters for the API call
            $queryParams = [
                'rows' => $rows,
                'search' => $searchTerm,
            ];

            if ($channelId) {
                $queryParams['channel_id'] = $channelId;
            }

            // Make the API call with the query parameters
            $response = Http::get($apiEndpoint, $queryParams);

            // Handle the response from the third-party API
            if ($response->successful()) {
                $responseData = $response->json(); // Extract the response data from the API response

                // Check if the response contains the expected data structure
                if (isset($responseData['status']) && $responseData['status'] === 'success' && isset($responseData['teams'])) {
                    $teams = $responseData['teams'] ?? []; // Default to empty array if 'teams' is not set
                    $meta = $responseData['meta'] ?? []; // Default to empty array if 'meta' is not set

                    // Transform the response data
                    $transformedTeams = array_map(function ($team) {
                        return [
                            'id' => $team['id'] ?? null,
                            'title' => $team['title'] ?? '',
                            'type' => $team['type'] ?? '',
                            'event_id' => $team['team_id'] ?? null,
                            'subject_type' => 'BookCallUserEvent',
                            'created_at' => $team['created_at'] ?? null,
                            'updated_at' => $team['updated_at'] ?? null,
                        ];
                    }, $teams);

                    // Return the transformed data
                    return response()->json([
                        'status' => 'success',
                        'teams' => $transformedTeams,
                        'meta' => [
                            'total' => $meta['total'] ?? 0,
                            'per_page' => $rows,
                            'current_page' => $meta['current_page'] ?? 1,
                            'last_page' => $meta['last_page'] ?? 1,
                            'from' => $meta['from'] ?? 1,
                            'to' => $meta['to'] ?? $rows,
                        ],
                        'message' => 'Teams fetched successfully'
                    ]);
                } else {
                    // Return error response if the expected structure is not found
                    return response()->json([
                        'message' => 'Unexpected response structure from API.',
                        'error' => $responseData
                    ], 500);
                }
            } else {
                // Log error if request was not successful
                \Log::error("Failed to fetch team data: " . $response->body());

                // Return error response
                return response()->json([
                    'message' => 'Failed to fetch team data.',
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Log any exceptions that occur during the request
            \Log::error("Error fetching team data: " . $e->getMessage());

            // Return error response
            return response()->json([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }








     public function newTeamindex(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return NewTeamResource::collection(
            $this->teamRepository->allWithSearch(
                ['*'],
                [],
                $rows
            ))->additional([
            'meta' => [
                'total_teams' => $this->teamRepository->totalTeams(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * Function to Update Team
     */

    public function update(Request $request, $teamId)
    {
        try {
            // Extract payload from the request
            $payload = $request->all();

            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Build the full API endpoint URL with the team ID
            $apiEndpoint = "{$baseApiUrl}teams/{$teamId}";

            // Send the PUT request with the payload
            $response = Http::put($apiEndpoint, $payload);

            // Handle the response from the third-party API
            if ($response->successful()) {
                $responseData = $response->json(); // Extract the response data from the API response

                // Convert teamMembers array to a comma-separated string
                $teamMembers = implode(',', $payload['teamMembers']);

                // Find the existing team by team_id and update the local database
                $team = Team::where('team_id', $teamId)->first();

                if ($team) {
                    $team->update([
                        'title' => $payload['name'],
                        'team_members' => $teamMembers,
                        "type" => 'Team Event',
                        'slug' =>env('REDIRECT_URL').$request->slug,
                        'description' =>$request->description,
                        'organizationId' =>$request->organizationId,
                        'updated_at' => $responseData['data']['updated_at'],
                    ]);
                }

                return response()->json([
                    'message' => 'Team updated successfully',
                    'data' => $responseData['data']
                ], 200);
            } else {
                // Log error if request was not successful
                \Log::error("Failed to update team data: " . $response->body());

                // Return error response
                return response()->json([
                    'message' => 'Failed to update team data.',
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Log any exceptions that occur during the request
            \Log::error("Error updating team data: " . $e->getMessage());

            // Return error response
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }



    public function export(Request $request): JsonResponse
    {
        // Get the currently authenticated user
        $user = Auth::user();

        // Dispatch the job to export team data for the authenticated user
        if ($user) {
            TeamCsvExportJob::dispatch($request->all(), $user);
        } else {
            return apiResponse('Unauthorized', '', 401);
        }

        // Return a response indicating that the export process has started
        return apiResponse('', 'Team CSV file exporting started');
    }

    public function AddTeamMember(Request $request)
    {
        $user = User::findOrFail($request->userId);

        $data = [
            'teamId' => $request->teamId,
            'userId' => $user->meeting_id,
            'teamRoleId' => $request->teamRoleId
        ];

        try {
            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Build the full API endpoint URL with query parameters
            $apiEndpoint = "{$baseApiUrl}team-members";

            // Send the GET request
            $response = Http::post($apiEndpoint, $data);

            // Handle the response
            if ($response->successful()) {

                $responseData = $response->json()['data'];

                $teamResponse = Http::get($baseApiUrl . "teams/" . $request->teamId);

                $teamResponseData = $teamResponse->json()['data'];

                $acceptUrl = "{$baseApiUrl}team-invitation/accept?userId=$user->meeting_id&teamId=$request->teamId";

                // Send invitation email
                Mail::to($user->email)->send(new InviteTeamMember($teamResponseData['name'], $user->first_name, $acceptUrl));

                return response()->json([
                    'status' => 'success',
                    'data' => $responseData,
                    'message' => 'Team Member Created and Mail Sent Successfully'
                ], 200);
            } else {
                Log::error("Failed to fetch data: " . $response->body());
                $error = json_decode($response->body(), true);
                return response()->json([$error], $response->status());
            }
        } catch (\Exception $e) {
            Log::error("Error fetching data: " . $e->getMessage());
            return response()->json(['message' => 'Error: ' . $e->getMessage()['message']], 500);
        }
    }

    /**
     * Function For My Team
     */

     public function myTeam()
     {
        try {
            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');
            $userId = Auth::id();
            $meeting_id  = User::where('id',$userId)->value('meeting_id');

            if (!$meeting_id) {
                return response()->json([
                    'status' => 'success',
                    'data' => [],
                    'message' => 'You are not registered in the Scheduling App yet.'
                ], 200);
            }


            // Build the full API endpoint URL with query parameters
            $apiEndpoint = "{$baseApiUrl}my-team/{$meeting_id}";

            // Send the GET request
            $response = Http::get($apiEndpoint);

            // Handle the response
            if ($response->successful()) {
                return $response->json(); // Extract only the 'data' array from the API response
            } else {
                Log::error("Failed to fetch data: " . $response->body());
                return response()->json(['message' => 'Failed to fetch data.'], $response->status());
            }
        } catch (\Exception $e) {
            Log::error("Error fetching data: " . $e->getMessage());
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
     }

     /**
      * function to create Add Team Function
      */
    public function createTeam(Request $request)
    {
        try {
            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Extract the payload from the request
            $payload = $request->all();

            // Build the full API endpoint URL for creating a team
            $apiEndpoint = "{$baseApiUrl}teams";

            // Send the POST request with the payload
            $response = Http::post($apiEndpoint, $payload);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json(); // Extract the response data from the API response

                // Convert teamMembers array to a comma-separated string
                $teamMembers = implode(',', $payload['teamMembers']);

                // Save the team data to your local database
                Team::create([
                    'team_id' => $responseData['data']['id'],
                    'title' => $payload['name'],
                    'slug' =>env('REDIRECT_URL').$request->slug,
                    'description' =>$request->description,
                    'organizationId' =>$request->organizationId,
                    'type' => 'Team Event',
                    'team_members' => $teamMembers,
                    'created_at' => $responseData['data']['created_at'],
                    'updated_at' => $responseData['data']['updated_at'],
                ]);

                return response()->json([
                    'message' => 'Team created successfully',
                    'data' => $responseData['data']
                ], 201);
            } else {
                // Handle unsuccessful response
                $errorCode = $response->status();
                // Return error response with appropriate status code
                return response()->json([
                    'status' =>'success',
                    'data' => [],
                    'message' => 'Failed to create team.',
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


    public function deleteTeam(Request $request, $teamId)
    {
        try {
            $userId = Auth::id();

            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Step 1: Get all events by team ID from the third-party API
            $eventEndpoint = "{$baseApiUrl}team-event/{$teamId}";
            $eventResponse = Http::get($eventEndpoint);

            if ($eventResponse->successful()) {
                $eventData = $eventResponse->json();

                if (!empty($eventData['data'])) {
                    foreach ($eventData['data'] as $event) {
                        $eventId = $event['id'];

                        // Step 2: Get future bookings for the event and update their status
                        $futureBookings = BookACallMeeting::where('event_id', $eventId)
                            ->where('start_time', '>', Carbon::now('UTC'))
                            ->get();

                        foreach ($futureBookings as $booking) {
                            $booking->meeting_status = 'CANCELLED';
                            $booking->save();
                        }
                    }

                    // Step 3: Delete the team using the third-party API
                    $deleteEndpoint = "{$baseApiUrl}teams/{$teamId}";
                    $deleteResponse = Http::delete($deleteEndpoint);

                    if ($deleteResponse->successful()) {
                        return response()->json([
                            'message' => 'Team deleted successfully and associated future event bookings cancelled.'
                        ], 200);
                    } else {
                        // Handle unsuccessful delete response
                        $errorCode = $deleteResponse->status();
                        $errorBody = $deleteResponse->body();
                        Log::error('Error occurred while deleting team. Response body: ' . $errorBody);

                        return response()->json([
                            'message' => 'Failed to delete team.',
                            'error' => $errorBody
                        ], $errorCode);
                    }
                } else {
                    return response()->json([
                        'message' => 'No events found for the specified team.'
                    ], 404);
                }
            } else {
                // Handle unsuccessful event fetch response
                $errorCode = $eventResponse->status();
                $errorBody = $eventResponse->body();
                Log::error('Error occurred while fetching events. Response body: ' . $errorBody);

                return response()->json([
                    'message' => 'Failed to fetch event details.',
                    'error' => $errorBody
                ], $errorCode);
            }
        } catch (\Exception $e) {
            // Handle exceptions
            Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getToken()
    {
        try {

            // Get the authenticated user's ID
            $userId = Auth::id();
            if (!$userId) {
                return response()->json(['message' => 'User not authenticated.'], 401);
            }

            // Get the meeting_id based on the authenticated user's ID
            $meetingId = User::where('id', $userId)->value('meeting_id');
            if (!$meetingId) {
                return response()->json(['message' => 'Register in the Scheduling App first'], 404);
            }

            // Get the base URL from .env file

            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for update
            $apiEndpoint = "{$baseApiUrl}get-token/{$meetingId}";

            // Send the GET request with query parameters
            $response = Http::get($apiEndpoint);

            // Print the full response for debugging
            $responseData = $response->json();

            // Log the third-party API response
            logger()->info('Third-party API response:', ['response' => $responseData]);

            // Handle the response
            if ($response->successful()) {
                // Check for required fields in the response
                if (!isset($responseData['id']) || !isset($responseData['email_token'])) {
                    return response()->json(['message' => 'Incomplete response data.'], 500);
                }


                // Construct the URL with the desired query parameters
                $redirectUrl = 'https://scheduling-app-development.lawsikho.dev/manage-calendar?userId=' . $responseData['id'] . '&token=' . $responseData['email_token'];

                return response()->json([
                    'redirectUrl' => $redirectUrl
                ]);
            } else {
                return response()->json(['message' => 'Failed to retrieve data from the API.'], 500);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function getDefaultTeamById(Request $request)
    {
        try {
            // Retrieve team IDs from the query parameter 'search'
            $teamIds = $request->query('search');

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Call the third-party API
            $response = Http::get($baseApiUrl . 'teamById', [
                'search' => $teamIds
            ]);

            // Log the third-party API response
            logger()->info('Third-party API response:', $response->json());

            // Check if the third-party API call was successful
            if ($response->successful()) {
                return $response->json();
            } elseif ($response->clientError()) {
                return response()->json(['error' => 'Client error: ' . $response->body()], $response->status());
            } elseif ($response->serverError()) {
                return response()->json(['error' => 'Server error: ' . $response->body()], $response->status());
            } else {
                return response()->json(['error' => 'Unexpected error'], 500);
            }
        } catch (\Exception $e) {
            // Log the exception message
            logger()->error('Exception occurred:', ['message' => $e->getMessage()]);

            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

}

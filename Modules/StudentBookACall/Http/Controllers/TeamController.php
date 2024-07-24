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
            // Determine the number of rows to fetch (default to 15 if not specified)
            $rows = $request->query('rows', 15);
            $searchName = $request->query('search');

            // Fetch data from the local database
            $localTeams = $this->studentTeamRepository->allWithSearch(['*'], [], $rows);

            // Fetch data from the third-party API
            $baseApiUrl = env('MEETING_API_BASE_URL');
            $apiEndpoint = "{$baseApiUrl}student-team";

            // Prepare the query parameters
            $queryParams = [
                'rows' => $rows,
            ];

            if ($searchName) {
                $queryParams['search'] = $searchName;
            }

            $response = Http::get($apiEndpoint, $queryParams);

            // Check if the request was successful
            if ($response->failed()) {
                throw new \Exception('Failed to fetch teams from third-party API');
            }

            // Decode the response JSON
            $thirdPartyTeams = $response->json();

            // Check if 'data' key exists in the response
            if (!isset($thirdPartyTeams['data'])) {
                throw new \Exception('Invalid response structure from third-party API');
            }

            // Transform the local teams data
            $transformedLocalTeams = $localTeams->map(function ($team) {
                return [
                    'id' => $team->id,
                    'title' => $team->title,
                    'type' => $team->type,
                    'event_id' => $team->team_id,
                    'subject_type' => 'BookCallUserEvent',
                    'created_at' => $team->created_at,
                    'updated_at' => $team->updated_at,
                ];
            });

            // Transform the third-party teams data
            $transformedThirdPartyTeams = collect($thirdPartyTeams['data'])->map(function ($team) {
                return [
                    'id' => $team['id'],
                    'title' => $team['name'],
                    'type' => 'Team Event',
                    'event_id' => $team['id'],
                    'subject_type' => 'BookCallUserEvent',
                    'created_at' => $team['created_at'],
                    'updated_at' => $team['updated_at'],
                ];
            });

            // Combine local teams and third-party teams
            $combinedTeams = $transformedLocalTeams->toBase()->merge($transformedThirdPartyTeams);

            // Convert combined teams to a collection of TeamResource
            $teamResourceCollection = TeamResource::collection($combinedTeams);

            return $teamResourceCollection->additional([
                'meta' => [
                    'total' => $this->studentTeamRepository->totalTeams(),
                    'range' => $this->calculateRangeForCursor($rows)
                ]
            ]);
        } catch (\Exception $e) {
            // Log the error
            Log::error('Error fetching teams: ' . $e->getMessage());

            // Return error response
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch teams',
            ], 500);
        }
    }



    // public function newTeamindex(Request $request)
    // {
    //     try {
    //         // Determine the number of rows to fetch (default to 15 if not specified)
    //         $rows = $request->query('rows', 15);
    //         $searchName = $request->query('search');
    //         $baseApiUrl = env('MEETING_API_BASE_URL');
    //         $apiEndpoint = "{$baseApiUrl}teams";

    //         // Prepare the query parameters
    //         $queryParams = [
    //             'rows' => $rows,
    //         ];

    //         if ($searchName) {
    //             $queryParams['search'] = $searchName;
    //         }

    //         // Fetch data from the third-party API
    //         $response = Http::get($apiEndpoint, $queryParams);

    //         // Check if the request was successful
    //         if ($response->failed()) {
    //             throw new \Exception('Failed to fetch teams from third-party API');
    //         }

    //         // Decode the response JSON
    //         $data = $response->json();

    //         // Check if the necessary keys exist in the response
    //         if (!isset($data['data']) || !isset($data['meta'])) {
    //             throw new \Exception('Invalid response structure from third-party API');
    //         }

    //         $teams = $data['data'];
    //         $paginationMeta = $data['meta'];

    //         // Transform the teams data to include team members
    //         $transformedTeams = collect($teams)->map(function ($team) {
    //             // Map the team members to include meeting_id and local database id
    //             $teamMembers = collect($team['teamMembers'])->map(function ($member) {
    //                 $localUser = User::where('meeting_id', $member['id'])->first();
    //                 return [
    //                     'id' => $localUser ? $localUser->id : null,
    //                     'meeting_id' => $member['id'],
    //                     'name' => $member['name'],
    //                     'email' => $member['email'],
    //                 ];
    //             });

    //             return [
    //                 'id' => $team['id'],
    //                 'organizationId' => $team['organizationId'],
    //                 'name' => $team['name'],
    //                 'slug' => $team['slug'],
    //                 'description' => $team['description'],
    //                 'created_at' => $team['created_at'],
    //                 'updated_at' => $team['updated_at'],
    //                 'deleted_at' => $team['deleted_at'],
    //                 'count' => $team['count'],
    //                 'teamMembers' => $teamMembers,
    //             ];
    //         });

    //         // Return JSON response with transformed teams data and pagination metadata
    //         return response()->json([
    //             'status' => 'success',
    //             'data' => $transformedTeams,
    //             'meta' => [
    //                 'total' => $paginationMeta['total'] ?? 0,
    //                 'per_page' => $paginationMeta['per_page'] ?? $rows,
    //                 'current_page' => $paginationMeta['current_page'] ?? 1,
    //                 'last_page' => $paginationMeta['last_page'] ?? 1,
    //                 'next_page_url' => $paginationMeta['next_page_url'] ?? null,
    //                 'prev_page_url' => $paginationMeta['prev_page_url'] ?? null,
    //             ],
    //         ], 200);

    //     } catch (\Exception $e) {
    //         // Log the error
    //         Log::error('Error fetching teams: ' . $e->getMessage());

    //         // Return error response
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Failed to fetch teams',
    //         ], 500);
    //     }
    // }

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
                        'slug' => $request->slug,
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
                    'slug' =>$request->slug,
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

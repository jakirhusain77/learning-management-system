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
use Modules\StudentBookACall\Emails\InviteTeamMember;
use Illuminate\Support\Facades\Mail;

class TeamController extends Controller
{
    use TeamTrait;
    public function __construct(
        protected TeamsRepositoryInterface $teamRepository,
    ) {
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request)
    {
        try {
            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Determine the number of rows to fetch (default to 10 if not specified)
            $rows = $request->query('rows', 10); // Default to 10 records if 'rows' parameter is not provided or invalid

            // Build the full API endpoint URL with query parameters
            $apiEndpoint = "{$baseApiUrl}teams?per_page={$rows}";

            // Send the GET request
            $response = Http::get($apiEndpoint);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json()['data']['data']; // Extract only the 'data' array from the API response

                // Extract pagination and meta data from the API response
                $paginationData = $response->json()['data'];

                // Prepare pagination links
                $links = [
                    "first" => $paginationData['first_page_url'] ?? null,
                    "last" => $paginationData['last_page_url'] ?? null,
                    "prev" => $paginationData['prev_page_url'] ?? null,
                    "next" => $paginationData['next_page_url'] ?? null
                ];

                // Prepare meta data
                $meta = [
                    "path" => $paginationData['path'] ?? null,
                    "per_page" => $paginationData['per_page'] ?? null,
                    "total" => $paginationData['total'] ?? 0,
                    "range" => [
                        'from' => 1,
                        'to' => count($responseData),
                        'total' => $paginationData['total'] ?? 0
                    ]
                ];

                // Return the structured JSON response
                return response()->json([
                    'data' => $responseData,
                    'links' => $links,
                    'meta' => $meta,
                    'message' => 'Teams Fetched Successfully'
                ], 200);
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
     * Function to Update Team
     */
    public function update(Request $request, $teamId)
    {
        try {
            $payload = $request->all();

            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Build the full API endpoint URL with query parameters
            $apiEndpoint = "{$baseApiUrl}teams/$teamId";

            // Send the GET request
            $response = Http::put($apiEndpoint, $payload);

            // Handle the response
            if ($response->successful()) {
                return $response;
            } else {
                Log::error("Failed to fetch data: " . $response->body());
                return response()->json(['message' => 'Failed to fetch data.'], $response->status());
            }
        } catch (\Exception $e) {
            Log::error("Error fetching data: " . $e->getMessage());
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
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

            // Build the full API endpoint URL with query parameters
            $apiEndpoint = "{$baseApiUrl}my-team/{$meeting_id}";

            // Send the GET request
            $response = Http::get($apiEndpoint);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json(); // Extract only the 'data' array from the API response

                 return $responseData;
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

                // Optionally, log the API response data
                \Log::info('API response:', ['data' => $responseData]);

                // Optionally, you can save the team data to your local database
                // Team::create($responseData);

                return $responseData;
            } else {
                // Handle unsuccessful response
                $errorCode = $response->status();
                $errorBody = $response->body();
                \Log::error('Error occurred while creating team. Response body: ' . $errorBody);

                // Return error response with appropriate status code
                return response()->json([
                    'message' => 'Failed to create team.',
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

     public function deleteTeam(Request $request,$teamId)
    {
        try {
            // Get the base URL from .env file or configuration
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Build the full API endpoint URL for creating a team
            $apiEndpoint = "{$baseApiUrl}teams/{$teamId}";

            // Send the POST request with the payload
            $response = Http::delete($apiEndpoint);

            // Handle the response
            if ($response->successful()) {

                $responseData = $response->json();

                // Optionally, you can save the team data to your local database
                // Team::create($responseData);

                return $responseData;
            } else {
                // Handle unsuccessful response
                $errorCode = $response->status();
                $errorBody = $response->body();
                \Log::error('Error occurred while creating team. Response body: ' . $errorBody);

                // Return error response with appropriate status code
                return response()->json([
                    'message' => 'Failed to create team.',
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

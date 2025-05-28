<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Carbon\Carbon;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Course\Entities\Course;
use Modules\Student\Entities\Student;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Entities\DefaultTeam;
use Modules\StudentBookACall\Entities\Team;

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
        $teamData = Team::whereNotIn('status', [Team::DELETE, Team::PERSONALMEETING])
            ->select('team_id as id', 'title as name')
            ->get();

        $response = [
            'status' => 'success',
            'data' => $teamData,
            'message' => 'Teams Fetched Successfully',
        ];

        return response()->json($response);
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
            // Retrieve the authenticated user's ID
            $userId = Auth::id();

            // Retrieve the meeting_id corresponding to the authenticated user
            $meeting_id = User::where('id', $userId)->value('meeting_id');

            if (!$meeting_id) {
                return response()->json([
                    'status' => 'success',
                    'data' => [],
                    'message' => 'You are not registered in the Scheduling App yet.'
                ], 200);
            }

            // Get the team IDs from the request
            $teamIds = $request->input('team_ids', []);

            // Check for existing default teams for the user
            $existingDefaultTeams = DefaultTeam::where('userId', $meeting_id)->get();

            $existingTeamIds = $existingDefaultTeams
                ->pluck('subject_ids')
                ->flatten()
                ->map(function ($item) {
                    return (int) $item; // Convert to integer
                })
                ->toArray();

            // Filter out the team IDs that already exist
            $newTeamIds = array_diff($teamIds, $existingTeamIds);

            if (empty($newTeamIds)) {
                return response()->json([
                    'message' => 'No new teams to add.'
                ], 200);
            }

            // Store new default teams in the local database
            foreach ($newTeamIds as $newTeamId) {
                DefaultTeam::create([
                    'userId' => $meeting_id,
                    'subject_type' => Team::class,
                    'subject_ids' => json_encode([$newTeamId]),
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Default team(s) created successfully.',
                'data' => $newTeamIds
            ], 201);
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
            // Retrieve the authenticated user's ID
            $userId = Auth::id() ?? 1;

            // Retrieve the meeting_id corresponding to the authenticated user
            $meeting_id = User::where('id', $userId)->value('meeting_id');

            if (!$meeting_id) {
                return response()->json([
                    'status' => 'success',
                    'teams' => [],
                    'data' => [],
                    'message' => 'You are not registered in the Scheduling App yet.',
                ], 200);
            }

            // Retrieve the default teams for the user from the local database
            $defaultTeams = DefaultTeam::where('userId', $meeting_id)->get();

            if ($defaultTeams->isEmpty()) {
                return response()->json([
                    'status' => 'success',
                    'teams' => [],
                    'data' => [],
                    'message' => 'No default teams found for the user.',
                ], 200);
            }


            // Collect and decode team IDs from the default teams
            $teamIds = $defaultTeams->pluck('subject_ids')->flatten()->map(function ($item) {
                return json_decode($item, true);
            })->flatten()->unique()->toArray();


            // Fetch team details based on the collected team IDs
            $teams = Team::whereIn('team_id', $teamIds)->get(['team_id', 'title']);

            if ($teams->isEmpty()) {
                return response()->json([
                    'status' => 'success',
                    'teams' => [],
                    'data' => [],
                    'message' => 'No teams found for the provided team IDs.',
                ], 200);
            }

            // Log the fetched teams
          //  \Log::info('Fetched teams:', ['teams' => $teams]);

            // Format the response
            $responseTeams = $teams->map(function ($team) {
                return [
                    'id' => $team->team_id,
                    'name' => $team->title,
                ];
            });

            // Log the formatted response
           // \Log::info('Formatted default teams:', ['data' => $responseTeams]);

            return response()->json([
                'status' => 'success',
                'teams' => $responseTeams,
                'data' => $responseTeams,
                'message' => 'Default teams retrieved successfully.',
            ], 200);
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
            // Retrieve the authenticated user's ID
            $userId = Auth::id() ?? 1;

            // Retrieve the meeting_id corresponding to the authenticated user
            $meeting_id = User::where('id', $userId)->value('meeting_id');
            if (!$meeting_id) {
                return response()->json([
                    'message' => 'Register in the Scheduling App first'
                ], 404);
            }

            // Find the default team entries for the user
            $defaultTeams = DefaultTeam::where('userId', $meeting_id)->get();


            if ($defaultTeams->isEmpty()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'No default teams found for the user to delete.',
                ], 200);
            }

            // Delete the default team entries for the user
            DefaultTeam::where('userId', $meeting_id)->delete();

            // Optionally, log the deleted default teams
          //  \Log::info('Deleted default teams:', ['userId' => $meeting_id, 'teams' => $defaultTeams]);

            return response()->json([
                'status' => 'success',
                'message' => 'Default team(s) deleted successfully.',
            ], 200);
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }


    /**
     * function to create team booking
     * @param \Illuminate\Http\Request $request
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function createTeamBooking(Request $request)
    {
        try {
            $startTime = Carbon::parse($request->startTime, $request->timeZone)->setTimezone('UTC');
            $endTime = Carbon::parse($request->endTime, $request->timeZone)->setTimezone('UTC');
            $request->merge([
                'startTime' => $startTime->format('Y-m-d\TH:i:s\Z'),
                'endTime' => $endTime->format('Y-m-d\TH:i:s\Z')
            ]);

            // Get the logged-in student
            $student = Auth::user();

            // Extract payload from the request and add student details
            $payload = $request->all();
            $payload['student_name'] = $student->full_name;
            $payload['student_email'] = $student->email;
            $payload['student_phone'] = $student->phone; // Ensure the phone attribute is available in the User model

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for creating a booking
            $apiEndpoint = $baseApiUrl . 'team/bookings';

            // Check team booking for regular meeting assignment
            if ($request->has('memberId')) {
                $apiEndpoint = $baseApiUrl . 'team/booking/regular';
            }

            // Send the POST request with headers
            $response = Http::post($apiEndpoint, $payload);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();

                // Check if the response contains the meeting ID in the data array
                if (isset($responseData['data']['id'])) {

                    //$user = User::where('meeting_id', $request->userId)->select('id', 'full_name','meeting_id')->first();
                    $course_name = Course::where('id', $request->courseId)->pluck('course_name')->first();


                    $newPayload = [
                        'meeting_id' => $responseData['data']['id'],
                        'event_id' => $request->eventId,
                        'meeting_title' => $responseData['data']['title'],
                        'meeting_description' => $request->description,
                        'start_time' => $startTime->format('Y-m-d H:i:s'),
                        'end_time' => $endTime->format('Y-m-d H:i:s'),
                        'event_status' => "1",
                        'meeting_date' => (new DateTime($request->startTime))->format('Y-m-d'),
                        'meeting_status' => 'ACCEPTED',
                        'meeting_link' => $responseData['data']['meetingUrl'],
                        'metadata' => $responseData['data']['metadata'],
                        'student_id' => $student->id,
                        'attendeeTimeZone' => $responseData['data']['attendeeTimeZone'],
                        'adminTimeZone' => $responseData['data']['adminTimeZone'],
                        'studentResponses' => $responseData['data']['responses'],
                        'course_id' => $request->courseId,
                        'instructor_id' => $responseData['data']['userId'],
                        //'instructor_name' => $user->full_name,
                        'student_name' => $student->full_name,
                        'student_email' => $student->email,
                        'student_phone' => $student->phone,
                        'channel_id' => 1,
                        'course_name' => $course_name,
                        'team_id' => $request->teamId,
                    ];

                    // Check team booking for regular meeting assignment
                    if ($request->has('memberId')) {
                        $newPayload['instructor_id'] = $request->memberId;
                    }

                    $bookACallAPI = env('BOOK_A_CALL_API');

                    // Append the endpoint to the base URL for creating a booking
                    $bookACallApiEndPoint = $bookACallAPI . 'booking/create';

                    // Send the POST request with the new payload
                    $bookACallResponse = Http::post($bookACallApiEndPoint, $newPayload);

                    if ($bookACallResponse->successful()) {
                        $booking = $bookACallResponse->json()['data'];

                        // Check if the response contains the meeting ID in the data array
                        if (isset($booking['id'])) {
                            $booking['start_time'] = Carbon::parse($booking['start_time'], 'UTC')->setTimezone($booking['attendeeTimeZone'])->format('Y-m-d H:i:s');
                            $booking['end_time'] = Carbon::parse($request->endTime, 'UTC')->setTimezone($booking['attendeeTimeZone'])->format('Y-m-d H:i:s');
                            return response()->json([
                                'status' => 'success',
                                'data' => $booking,
                                'message' => 'Booking created successfully'
                            ], 201);
                        } else {
                            return response()->json([
                                'message' => 'Failed to create booking.',
                                'status' => 'error'
                            ], $bookACallResponse->status());
                        }
                    } else {
                        // Log the error response
                        Log::error('Failed to create booking in BookACall API: ' . $bookACallResponse->body());
                        return response()->json([
                            'message' => 'Failed to create booking.',
                            'status' => 'error'
                        ], $bookACallResponse->status());
                    }
                } else {
                    return response()->json([
                        'status' => 'success',
                        'data' => [],
                        'message' => 'No slots found.'
                    ], 200);
                }
            } else {
                // Handle API error response
                $errorDetails = $response->json();
                Log::error('Failed to create booking: ' . $response->body());

                return response()->json([
                    'status' => 'Error',
                    'message' => "This slots is not available for booking, please try for another time slot."
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Log the exception
            Log::error('Exception occurred: ' . $e->getMessage());

            return response()->json([
                'error' => 'Something went wrong',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}

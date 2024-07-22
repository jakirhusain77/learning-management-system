<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Carbon\Carbon;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\Student\Entities\Student;
use Modules\StudentBookACall\Entities\BookACallMeeting;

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

            // Send the POST request with headers
            $response = Http::post($apiEndpoint, $payload);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();

                // Check if the response contains the meeting ID in the data array
                if (isset($responseData['data']['id'])) {
                    $userId = User::where('meeting_id',$responseData['data']['userId'])->pluck('id')->first();

                    // Insert the data into your local database
                    $booking = new BookACallMeeting();
                    $booking->meeting_id = $responseData['data']['id']; // Assuming the ID from the third-party API response is in 'data' => 'id'
                    $booking->instructor_id = $userId; // Use userId from the request
                    $booking->event_id = $request->eventId;
                    $booking->meeting_title = $request->title ?? 'Default Title'; // Use default if not provided
                    $booking->meeting_description = $request->description ?? 'Please remember to start the recording once the meeting begins';
                    $booking->start_time = $request->startTime;
                    $booking->end_time = $request->endTime;
                    $booking->team_id = $request->teamId ?? null;
                    $booking->course_id = $request->course_id ?? null;

                    // Explicitly set the event status
                    $booking->event_status = "1";

                    // Extract the date from start_time
                    $startDateTime = new DateTime($request->startTime);
                    $booking->meeting_date = $startDateTime->format('Y-m-d');

                    $booking->meeting_status = 'ACCEPTED';
                    $booking->meeting_link = $responseData['data']['meetingUrl'] ?? 'https://meet.google.com/fxu-vrkc-ewe'; // Assuming the meeting URL is returned in the response
                    $booking->metadata = json_encode($responseData['data']['metadata'] ?? []); // Encode as JSON string
                    $booking->student_id = $student->id; // Assign logged-in student's ID
                    $booking->attendeeTimeZone = $responseData['data']['attendeeTimeZone'];
                    $booking->adminTimeZone = $responseData['data']['adminTimeZone'] ?? "Asia/Kolkata";

                    $booking->save();

                    $booking->start_time = Carbon::parse($booking->start_time, 'UTC')->setTimezone($booking->attendeeTimeZone)->format('Y-m-d H:i:s');
                    $booking->end_time = Carbon::parse($request->endTime, 'UTC')->setTimezone($booking->attendeeTimeZone)->format('Y-m-d H:i:s');


                    return response()->json([
                        'status' => 'success',
                        'data' => $booking,
                        'message' => 'Booking created successfully'
                    ], 201);
                } else {
                    return response()->json(['error' => 'Meeting ID not found in response'], 400);
                }
            } else {
                // Log the error response
                \Log::error('Failed to create booking: ' . $response->body());
                return response()->json(['error' => 'Failed to create booking', 'details' => $response->body()], $response->status());
            }
        } catch (\Exception $e) {
            // Log the exception
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong', 'details' => $e->getMessage()], 500);
        }
    }

    //  public function rescheduleTeamBooking(Request $request)
    // {

    //     try {
    //         $student = Auth::user();
    //         // Extract payload from request
    //         $payload = $request->all();
    //         $payload['student_name'] = $student->full_name;
    //         $payload['student_email'] = $student->email;
    //         $payload['student_phone'] = $student->phone;

    //         // Get the base URL from .env file
    //         $baseApiUrl = env('MEETING_API_BASE_URL');

    //         // Append the endpoint to the base URL for update
    //         $apiEndpoint = $baseApiUrl . 'bookings/' . $bookingId;

    //         // Send the PUT request with headers
    //         $startTime = Carbon::parse($request->startTime, $request->timeZone)->setTimezone('UTC');
    //         $endTime = Carbon::parse($request->endTime, $request->timeZone)->setTimezone('UTC');
    //         $request->merge([
    //             'startTime' => $startTime->format('Y-m-d\TH:i:s\Z'),
    //             'endTime' => $endTime->format('Y-m-d\TH:i:s\Z')
    //         ]);
    //         $response = Http::put($apiEndpoint, $payload);

    //         // Handle the response
    //         if ($response->successful()) {
    //             $responseData = $response->json();

    //             \Log::info('API response:', ['data' => $responseData]);

    //             $booking = $responseData['data'];

    //             // Update the booking in your local database
    //             $bookingModel = BookACallMeeting::where('meeting_id', $booking['id'])->first();
    //             if ($bookingModel) {
    //                 // Check if start_time and end_time are available
    //                 if (isset($request->startTime) && isset($request->endTime)) {
    //                     if (isset($booking['adminTimeZone']) && isset($booking['attendeeTimeZone'])) {
    //                         $instructor = User::find($bookingModel->instructor_id);
    //                         $student = Student::find($bookingModel->student_id);

    //                         if ($instructor && $student) {
    //                             // Update booking details
    //                             $bookingModel->update([
    //                                 'start_time' => $request->startTime,
    //                                 'end_time' => $request->endTime,
    //                                 'meeting_date' => Carbon::parse($request->startTime)->toDateString()
    //                                 // Add other fields that need to be updated
    //                             ]);

    //                             // Log the updated booking details
    //                             \Log::info('Updated booking in local database:', ['booking' => $bookingModel]);
    //                         } else {
    //                             \Log::warning('Instructor or Student not found for booking ID: ' . $bookingId);
    //                         }
    //                     } else {
    //                         \Log::warning('Time zones not available for booking ID: ' . $bookingId);
    //                     }
    //                 } else {
    //                     \Log::warning('Start time or End time not provided for booking ID: ' . $bookingId);
    //                 }
    //             } else {
    //                 \Log::warning('Booking not found in local database for booking ID: ' . $bookingId);
    //             }


    //             // Fetch the updated booking details from the local database
    //             $updatedBookingModel = BookACallMeeting::with(['instructor', 'student'])->where('meeting_id', $booking['id'])->first();

    //             $meeting_duration = Carbon::parse($updatedBookingModel->start_time)->diffInMinutes(Carbon::parse($updatedBookingModel->end_time));
    //             $timezone = TimezoneHelper::getUserTimezone(Auth::user()->id);



    //             return response()->json([
    //                 'status' => 'success',
    //                 'data' => [
    //                     'meeting_id' => $updatedBookingModel->meeting_id,
    //                     'instructor_name' => $updatedBookingModel->instructor->name,
    //                     'instructor_email' => $updatedBookingModel->instructor->email,
    //                     'instructor_phone' => $updatedBookingModel->instructor->phone,
    //                     "meeting_title" => $updatedBookingModel->meeting_title,
    //                     "meeting_link" => $updatedBookingModel->meeting_link,
    //                     "meeting_description" => $updatedBookingModel->meeting_description,
    //                     "meeting_start_time" => Carbon::parse($updatedBookingModel->start_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
    //                     "meeting_end_time" => Carbon::parse($updatedBookingModel->end_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
    //                     "meeting_date" => $updatedBookingModel->meeting_date,
    //                     "meeting_duration" => $meeting_duration,
    //                     "meeting_status" => $updatedBookingModel->meeting_status,
    //                     "attendeeTimeZone" => $updatedBookingModel->attendeeTimeZone,
    //                     "adminTimeZone" => $updatedBookingModel->adminTimeZone,
    //                     "time_zone" =>  $updatedBookingModel->timezone,
    //                     "id" => $updatedBookingModel->event_id,
    //                     "start_time" => Carbon::parse($updatedBookingModel->start_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
    //                     "end_time" => Carbon::parse($updatedBookingModel->end_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
    //                     "student_feedback" => $updatedBookingModel->student_comment,
    //                     'feedback_status' => $updatedBookingModel->student_comment ? "Yes" : "No",
    //                     "team_id" => $updatedBookingModel->team?->id,
    //                     "team_title" => $updatedBookingModel->team?->title,
    //                     "course_id" => $updatedBookingModel->course?->id,
    //                     "course_name" => $updatedBookingModel->course?->course_name,
    //                     "event_status" => $updatedBookingModel->event_status
    //                 ],
    //                 'message' => 'Meeting has been updated'
    //             ], 200);
    //         } else {
    //             // Handle unsuccessful response
    //             $errorCode = $response->status();
    //             $errorBody = $response->body();
    //             \Log::error('Error occurred while updating meeting. Response body: ' . $errorBody);

    //             // Return error response with appropriate status code
    //             return response()->json([
    //                 'message' => 'Failed to update data.',
    //                 'error' => $errorBody  // You can adjust this to provide more specific error details if needed
    //             ], $errorCode);
    //         }
    //     } catch (\Exception $e) {
    //         // Handle exceptions
    //         \Log::error('Exception occurred: ' . $e->getMessage());
    //         return response()->json([
    //             'message' => 'Error: ' . $e->getMessage()
    //         ], 500);
    //     }

    // }

}

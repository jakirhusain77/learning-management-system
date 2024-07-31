<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Carbon\Carbon;
use DateTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Helpers\TimezoneHelper;
use Modules\StudentBookACall\Jobs\MeetingsCsvExportJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Course\Entities\Course;
use Modules\Student\Entities\Student;
use Modules\StudentBookACall\Emails\RescheduleBookingEmail;
use Modules\StudentBookACall\Transformers\MeetingResource;
use Modules\StudentBookACall\Transformers\PersonalMeetingResource;

trait MeetingBookingTrait
{

    /**
     * function to create booking api
     */

    public function createBooking(Request $request)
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

            // Extract instructor ID
            $user = User::where('meeting_id', $request->userId)->select('id', 'full_name')->first();

            // Extract payload from the request and add student details
            $payload = $request->all();
            $payload['responses']['name'] = $student->full_name;
            $payload['responses']['email'] = $student->email;
            $payload['student_name'] = $student->full_name;
            $payload['student_email'] = $student->email;
            $payload['student_phone'] = $student->phone;

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for creating a booking
            $apiEndpoint = $baseApiUrl . 'bookings';

            // Send the POST request with headers
            $response = Http::post($apiEndpoint, $payload);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();

                // Check if the response contains the meeting ID in the data array
                if (isset($responseData['data']['id'])) {
                    $newPayload = [
                        'meeting_id' => $responseData['data']['id'],
                        'event_id' => $request->eventId,
                        'meeting_title' => $responseData['data']['title'],
                        'meeting_description' => $request->description,
                        'start_time' => $request->startTime,
                        'end_time' => $request->endTime,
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
                        'instructor_id' => $user->id,
                        'instructor_name' => $user->full_name,
                        'student_name' => $student->full_name,
                        'student_email' => $student->email,
                        'student_phone' => $student->phone,
                        'channel_id' => 2
                    ];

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
                // Log the error response
                Log::error('Failed to create booking in initial API: ' . $response->body());
                return response()->json([
                    'error' => 'Failed to create booking.',
                    'status' => 'error'
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Log the exception
            Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Please try again later.'
            ], 500);
        }
    }

    /**
     * function to edit the booking
     */

    public function editBooking(Request $request, $bookingId)
    {
        try {
            $student = Auth::user();
            // Extract payload from request
            $payload = $request->all();
            $payload['student_name'] = $student->full_name;
            $payload['student_email'] = $student->email;
            $payload['student_phone'] = $student->phone;

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for update
            $apiEndpoint = $baseApiUrl . 'bookings/' . $bookingId;

            // Send the PUT request with headers
            if ($request->has('adminTimeZone')) {
                $startTime = Carbon::parse($request->startTime, $request->adminTimeZone)->setTimezone('UTC');
                $endTime = Carbon::parse($request->endTime, $request->adminTimeZone)->setTimezone('UTC');
            } else {
                $startTime = Carbon::parse($request->startTime, $request->timeZone)->setTimezone('UTC');
                $endTime = Carbon::parse($request->endTime, $request->timeZone)->setTimezone('UTC');
            }

            $request->merge([
                'startTime' => $startTime->format('Y-m-d\TH:i:s\Z'),
                'endTime' => $endTime->format('Y-m-d\TH:i:s\Z')
            ]);
            $response = Http::put($apiEndpoint, $payload);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();

                $booking = $responseData['data'];

                // Update the booking in your local database
                $bookingModel = BookACallMeeting::where('meeting_id', $booking['id'])->first();
                if ($bookingModel) {
                    // Check if start_time and end_time are available
                    if (isset($request->startTime) && isset($request->endTime)) {
                        if (isset($booking['adminTimeZone']) && isset($booking['attendeeTimeZone'])) {
                            $instructor = User::find($bookingModel->instructor_id);
                            $student = Student::find($bookingModel->student_id);

                            if ($instructor && $student) {
                                // Update booking details
                                $bookingModel->update([
                                    'start_time' => $request->startTime,
                                    'end_time' => $request->endTime,
                                    'meeting_date' => Carbon::parse($request->startTime)->toDateString(),
                                    'attendeeTimeZone' => $request->timeZone
                                    // Add other fields that need to be updated
                                ]);

                                // Log the updated booking details
                                \Log::info('Updated booking in local database:', ['booking' => $bookingModel]);
                            } else {
                                \Log::warning('Instructor or Student not found for booking ID: ' . $bookingId);
                            }
                        } else {
                            \Log::warning('Time zones not available for booking ID: ' . $bookingId);
                        }
                    } else {
                        \Log::warning('Start time or End time not provided for booking ID: ' . $bookingId);
                    }
                } else {
                    \Log::warning('Booking not found in local database for booking ID: ' . $bookingId);
                }


                // Fetch the updated booking details from the local database
                $updatedBookingModel = BookACallMeeting::with(['instructor', 'student'])->where('meeting_id', $booking['id'])->first();

                $meeting_duration = Carbon::parse($updatedBookingModel->start_time)->diffInMinutes(Carbon::parse($updatedBookingModel->end_time));
                $timezone = TimezoneHelper::getUserTimezone(Auth::user()->id);



                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'meeting_id' => $updatedBookingModel->meeting_id,
                        'instructor_name' => $updatedBookingModel->instructor->name,
                        'instructor_email' => $updatedBookingModel->instructor->email,
                        'instructor_phone' => $updatedBookingModel->instructor->phone,
                        "meeting_title" => $updatedBookingModel->meeting_title,
                        "meeting_link" => $updatedBookingModel->meeting_link,
                        "meeting_description" => $updatedBookingModel->meeting_description,
                        "meeting_start_time" => Carbon::parse($updatedBookingModel->start_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
                        "meeting_end_time" => Carbon::parse($updatedBookingModel->end_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
                        "meeting_date" => $updatedBookingModel->meeting_date,
                        "meeting_duration" => $meeting_duration,
                        "meeting_status" => $updatedBookingModel->meeting_status,
                        "attendeeTimeZone" => $updatedBookingModel->attendeeTimeZone,
                        "adminTimeZone" => $updatedBookingModel->adminTimeZone,
                        "time_zone" =>  $updatedBookingModel->timezone,
                        "id" => $updatedBookingModel->event_id,
                        "start_time" => Carbon::parse($updatedBookingModel->start_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
                        "end_time" => Carbon::parse($updatedBookingModel->end_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
                        "student_feedback" => $updatedBookingModel->student_comment,
                        'feedback_status' => $updatedBookingModel->student_comment ? "Yes" : "No",
                        "team_id" => $updatedBookingModel->team?->id,
                        "team_title" => $updatedBookingModel->team?->title,
                        "course_id" => $updatedBookingModel->course?->id,
                        "course_name" => $updatedBookingModel->course?->course_name,
                        "event_status" => $updatedBookingModel->event_status
                    ],
                    'message' => 'Meeting has been updated'
                ], 200);
            } else {
                // Handle unsuccessful response
                $errorCode = $response->status();
                $errorBody = $response->body();
                \Log::error('Error occurred while updating meeting. Response body: ' . $errorBody);

                // Return error response with appropriate status code
                return response()->json([
                    'message' => 'Failed to update data.',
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
     * function to show Reschedule booking
     */
    public function rescheduleShow($meetingId)
    {
        try {
            $meeting = BookACallMeeting::with(['team', 'course', 'instructor', 'event'])->where('meeting_id', $meetingId)->first();

            $data = [
                'meeting' => [
                    'meeting_id' => $meeting->meeting_id,
                    'meeting_title' => $meeting->meeting_title,
                    'meeting_date' => $meeting->meeting_date,
                    'start_time' => $meeting->start_time,
                    'end_time' => $meeting->end_time,
                    'meeting_status' => $meeting->meeting_status,
                    'student_id' => $meeting->student_id,
                    'student_comment' => $meeting->student_comment,
                    'instructor_comment' => $meeting->instructor_comment,
                    'meeting_link' => $meeting->meeting_link ?? null,
                    'created_at' => $meeting->created_at,
                    'updated_at' => $meeting->updated_at,
                ],
                'team' => [
                    'id' => $meeting->team->id ?? null,
                    'title' => $meeting->team->title ?? null,
                    'type' => $meeting->team->type ?? null,
                ],
                'course' => [
                    'id' => $meeting->course->id ?? null,
                    'course_name' => $meeting->course->course_name ?? null,
                ],
                'instructor' => [
                    'id' => $meeting->instructor->id ?? null,
                    'full_name' => $meeting->instructor->full_name ?? null,
                ],
                'event' => [
                    'event_id' => $meeting->event->event_id ?? null,
                    'user_id' => $meeting->event->user_id ?? null,
                    'event_title' => $meeting->event->event_title ?? null,
                    'event_length' => $meeting->event->event_length ?? null,
                ]
            ];

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'message' => 'Meeting fetched successfully'
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }

    public function myMeetings(Request $request, int $userId): AnonymousResourceCollection
    {
        $timezone = TimezoneHelper::getUserTimezone($userId);
        $rows = $request->has('rows') ? (int) $request->rows : 15;

        $meetingStatus = $request->meeting_status;
        $meetingDate = null;

        switch ($meetingStatus) {
            case "missed_calls":
                $request->merge(['meeting_status' => "MISSED"]);
                break;
            case "cancelled_calls":
                $request->merge(['meeting_status' => "CANCELLED"]);
                break;
            case "today_calls":
                $meetingDate = Carbon::today($timezone)->format('Y-m-d');
                break;
            case "upcoming_calls":
                $meetingDate = Carbon::tomorrow($timezone)->format('Y-m-d');
                break;
            case "passed_calls":
                $meetingDate = Carbon::yesterday($timezone)->format('Y-m-d');
                break;
            default:
                $meetingDate = Carbon::today($timezone)->format('Y-m-d');
                break;
        }

        if ($meetingDate) {
            $request->merge(['meeting_date' => $meetingDate]);
        }

        $meetings = $this->meetingRepository->allWithSearch(
            ['*'],
            ['student', 'event', 'instructor'],
            $rows
        );

        return MeetingResource::collection($meetings)->additional([
            'meta' => [
                $this->calculateRangeForCursor($rows),
                'range' => $this->calculateRangeForCursor($rows),
                'today_calls' => $this->meetingRepository->todayCalls(),
                'upcoming_calls' => $this->meetingRepository->upcomingMeetingsCallsCount(),
                'missed_calls' => $this->meetingRepository->missedCallsCount(),
                'cancelled_calls' => $this->meetingRepository->cancelledCallsCount(),
                'passed_meetings_count' => $this->meetingRepository->passedCallsCount(),
            ],
        ]);
    }


    public function export(int $userId): JsonResponse
    {
        $request = request();

        MeetingsCsvExportJob::dispatch(
            $request?->user(),
            $userId
        );

        return apiResponse('', 'Mettings CSV file exporting started');
    }

    /**
     * @param $rows
     * @return array
     */
    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->meetingRepository->allWithSearchWithOutPaginationCount();
        $from = 1;
        $to = min($totalRecordsCount, $rows);

        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }

            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->meetingRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                $from = $totalBeforeCursor + 1;
                $to = min($totalRecordsCount, $rows + $totalBeforeCursor);
            } else {
                $totalAfterCursor = $this->meetingRepository->allWithSearchCountWithPreviousPageCursor(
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

    public function cancelBooking($bookingId)
    {
        try {
            // Build the API URL
            $url = env('MEETING_API_BASE_URL') . "bookings/{$bookingId}/cancel";

            // Send the DELETE request to the third-party API
            $response = Http::post($url);

            // Check if the response is successful
            if ($response->successful()) {

                // Find the booking in your local database
                $booking = BookACallMeeting::where('meeting_id', $bookingId)->first();

                if ($booking) {
                    $booking->update(['meeting_status' => 'CANCELLED']);
                } else {
                    // If the booking is not found in your local database, return an error response
                    return response()->json([
                        'data' => [],
                        'status' => 'error',
                        'message' => 'Cannot Cancel the Booking'
                    ], 200);
                }

                // Return a success response
                return response()->json([
                    'data' => [],
                    'status' => 'success',
                    'message' => 'Booking has been cancelled'
                ], 200);
            } else {
                // Handle unsuccessful responses
                $statusCode = $response->status();
                if ($statusCode === 404) {
                    return response()->json(['error' => 'Booking not found'], $statusCode);
                } else {
                    return response()->json([
                        'data' => [],
                        'status' => 'error',
                        'message' => 'Failed to cancel booking'
                    ], $statusCode);
                }
            }
        } catch (\Exception $e) {
            // Log any exceptions that occur
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }


    public function editBookingInstructor(Request $request, $bookingId)
    {
        try {
            // Extract payload from request
            $payload = $request->all();

            if ($request->has('adminTimeZone')) {
                $startTime = Carbon::parse($request->startTime, $request->adminTimeZone)->setTimezone('UTC');
                $endTime = Carbon::parse($request->endTime, $request->adminTimeZone)->setTimezone('UTC');
            } else {
                $startTime = Carbon::parse($request->startTime, $request->timeZone)->setTimezone('UTC');
                $endTime = Carbon::parse($request->endTime, $request->timeZone)->setTimezone('UTC');
            }


            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for update
            $apiEndpoint = $baseApiUrl . 'bookings/' . $bookingId;

            // Send the PUT request with headers

            $response = Http::put($apiEndpoint, $payload);


            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();


                $booking = $responseData['data'];

                // Update the booking in your local database
                $bookingModel = BookACallMeeting::where('meeting_id', $booking['id'])->first();
                if ($bookingModel) {
                    // Check if start_time and end_time are available
                    if (isset($request->startTime) && isset($request->endTime)) {
                        // Check if timezones are available
                        if (isset($booking['adminTimeZone']) && isset($booking['attendeeTimeZone'])) {


                            $instructor = User::find($bookingModel->instructor_id);
                            $student = Student::find($bookingModel->student_id);

                            if ($instructor && $student) {
                                // Update booking details
                                $bookingModel->update([
                                    'start_time' =>  $startTime->format('Y-m-d\TH:i:s\Z'),
                                    'end_time' => $endTime->format('Y-m-d\TH:i:s\Z'),
                                    'meeting_date' => Carbon::parse($startTime)->toDateString(),
                                    'adminTimeZone' => $request->adminTimeZone
                                    // Add other fields that need to be updated
                                ]);


                                // Log the updated booking details
                                \Log::info('Updated booking in local database:', ['booking' => $bookingModel]);
                            } else {
                                \Log::warning('Instructor or Student not found for booking ID: ' . $bookingId);
                            }
                        } else {
                            \Log::warning('Time zones not available for booking ID: ' . $bookingId);
                        }
                    } else {
                        \Log::warning('Start time or End time not provided for booking ID: ' . $bookingId);
                    }
                } else {
                    \Log::warning('Booking not found in local database for booking ID: ' . $bookingId);
                }

                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'start_time' => $bookingModel->start_time,
                        'end_time' => $bookingModel->end_time,
                        'meeting_id' => $bookingModel->meeting_id,
                    ],
                    'message' => 'Meeting has been updated'
                ], 200);
            } else {
                // Handle unsuccessful response
                $errorCode = $response->status();
                $errorBody = $response->body();
                \Log::error('Error occurred while updating meeting. Response body: ' . $errorBody);

                // Return error response with appropriate status code
                return response()->json([
                    'message' => 'Failed to update data.',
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


    public function personalMeetings(Request $request)
    {
        $userId = Auth::user()->id;
        $timezone = TimezoneHelper::getUserTimezone($userId);
        $rows = $request->has('rows') ? (int) $request->rows : 15;


        $meetingStatus = $request->meeting_status;
        $meetingDate = null;

        switch ($meetingStatus) {
            case "missed_calls":
                $request->merge(['meeting_status' => "MISSED"]);
                break;
            case "cancelled_calls":
                $request->merge(['meeting_status' => "CANCELLED"]);
                break;
            case "today_calls":
                $meetingDate = Carbon::today($timezone)->format('Y-m-d');
                break;
            case "upcoming_calls":
                $meetingDate = Carbon::tomorrow($timezone)->format('Y-m-d');
                break;
            case "passed_calls":
                $meetingDate = Carbon::yesterday($timezone)->format('Y-m-d');
                break;
            default:
                $meetingDate = Carbon::today($timezone)->format('Y-m-d');
                break;
        }

        if ($meetingDate) {
            $request->merge(['meeting_date' => $meetingDate]);
        }

        $meetings = $this->personalRepository->allWithSearch(
            ['*'],
            ['student', 'event', 'instructor'],
            $rows
        );

        return PersonalMeetingResource::collection($meetings)->additional([

            'meta' => [
                $this->calculateRangeForCursor($rows),
                'range' => $this->calculateRangeForCursor($rows),
                'today_calls' => $this->personalRepository->todayCalls(),
                'upcoming_calls' => $this->personalRepository->upcomingMeetingsCallsCount(),
                'missed_calls' => $this->personalRepository->missedCallsCount(),
                'cancelled_calls' => $this->personalRepository->cancelledCallsCount(),
                'passed_meetings_count' => $this->personalRepository->passedCallsCount(),
            ],
        ]);
    }


    /*
     Get timezones
    */
    public function timezones(Request $request)
    {
        $baseApiUrl = env('MEETING_API_BASE_URL');

        $timezone = $request->query('first', 'Asia/Kolkata');

        // Build the full API endpoint URL with query parameters
        $apiEndpoint = "{$baseApiUrl}timezones?first=" . $timezone;

        $response = Http::get($apiEndpoint);

        if ($response->successful()) {
            return $response->json();
        } else {
            return response()->json([
                'status' => 'error',
                'timezones' => [],
                'message' => 'No timezone found.'
            ]);
        }
    }

    /**
     *
     * function to reschedule team booking
     */

    public function teamReschedule(Request $request)
    {
        try {
            $student = Auth::user();
            // Extract payload from request
            $payload = $request->all();
            $payload['student_name'] = $student->full_name;
            $payload['student_email'] = $student->email;
            $payload['student_phone'] = $student->phone;
            $payload['startDate'] = $request->startTime;
            $payload['endDate'] = $request->endTime;

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for update
            $apiEndpoint = $baseApiUrl . 'team/reschedule';

            // Send the PUT request with headers
            $startTime = Carbon::parse($request->startTime, $request->timeZone)->setTimezone('UTC');
            $endTime = Carbon::parse($request->endTime, $request->timeZone)->setTimezone('UTC');
            $request->merge([
                'startTime' => $startTime->format('Y-m-d\TH:i:s\Z'),
                'endTime' => $endTime->format('Y-m-d\TH:i:s\Z')
            ]);
            $response = Http::post($apiEndpoint, $payload);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();

                Log::info('API response:', ['data' => $responseData]);

                $booking = $responseData['data'];

                // Update the booking in your local database
                $bookingModel = BookACallMeeting::where('meeting_id', $booking['id'])->first();
                if ($bookingModel) {
                    // Check if start_time and end_time are available
                    if (isset($request->startTime) && isset($request->endTime)) {
                        if (isset($booking['adminTimeZone']) && isset($booking['attendeeTimeZone'])) {
                            $instructor = User::where('meeting_id', $booking['userId'])->pluck('id')->first();
                            $student = Student::find($bookingModel->student_id);

                            if ($instructor && $student) {
                                // Update booking details
                                $bookingModel->update([
                                    'start_time' => $request->startTime,
                                    'end_time' => $request->endTime,
                                    'meeting_date' => Carbon::parse($request->startTime)->toDateString(),
                                    'instructor_id' => $instructor,
                                    'attendeeTimeZone' => $booking['attendeeTimeZone'],
                                    'adminTimeZone' => $booking['adminTimeZone'],

                                    // Add other fields that need to be updated
                                ]);

                                // Log the updated booking details
                                Log::info('Updated booking in local database:', ['booking' => $bookingModel]);
                            } else {
                                Log::warning('Instructor or Student not found for booking ID: ' . $request->bookingId);
                            }
                        } else {
                            Log::warning('Time zones not available for booking ID: ' . $request->bookingId);
                        }
                    } else {
                        Log::warning('Start time or End time not provided for booking ID: ' . $request->bookingId);
                    }
                } else {
                    Log::warning('Booking not found in local database for booking ID: ' . $request->bookingId);
                }


                // Fetch the updated booking details from the local database
                $updatedBookingModel = BookACallMeeting::with(['instructor', 'student'])->where('meeting_id', $booking['id'])->first();

                $meeting_duration = Carbon::parse($updatedBookingModel->start_time)->diffInMinutes(Carbon::parse($updatedBookingModel->end_time));


                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'meeting_id' => $updatedBookingModel->meeting_id,
                        'instructor_name' => $updatedBookingModel->instructor->name,
                        'instructor_email' => $updatedBookingModel->instructor->email,
                        'instructor_phone' => $updatedBookingModel->instructor->phone,
                        "meeting_title" => $updatedBookingModel->meeting_title,
                        "meeting_link" => $updatedBookingModel->meeting_link,
                        "meeting_description" => $updatedBookingModel->meeting_description,
                        "meeting_start_time" => Carbon::parse($updatedBookingModel->start_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
                        "meeting_end_time" => Carbon::parse($updatedBookingModel->end_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
                        "meeting_date" => $updatedBookingModel->meeting_date,
                        "meeting_duration" => $meeting_duration,
                        "meeting_status" => $updatedBookingModel->meeting_status,
                        "attendeeTimeZone" => $updatedBookingModel->attendeeTimeZone,
                        "adminTimeZone" => $updatedBookingModel->adminTimeZone,
                        "time_zone" =>  $updatedBookingModel->timezone,
                        "id" => $updatedBookingModel->event_id,
                        "start_time" => Carbon::parse($updatedBookingModel->start_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
                        "end_time" => Carbon::parse($updatedBookingModel->end_time, 'UTC')->setTimezone($updatedBookingModel->attendeeTimeZone)->format('Y-m-d H:i:s'),
                        "student_feedback" => $updatedBookingModel->student_comment,
                        'feedback_status' => $updatedBookingModel->student_comment ? "Yes" : "No",
                        "team_id" => $updatedBookingModel->team_id,
                        "team_title" => $updatedBookingModel->team?->title,
                        "course_id" => $updatedBookingModel->course?->id,
                        "course_name" => $updatedBookingModel->course?->course_name,
                        "event_status" => $updatedBookingModel->event_status,
                        "team_type" => 'Team Event',
                        "event_id" => $updatedBookingModel->event_id,
                    ],
                    'message' => 'Meeting has been updated'
                ], 200);
            } else {
                // Handle unsuccessful response
                $errorCode = $response->status();
                $errorBody = $response->body();
                Log::error('Error occurred while updating meeting. Response body: ' . $errorBody);

                // Return error response with appropriate status code
                return response()->json([
                    'message' => 'Failed to update data.',
                    'error' => $errorBody  // You can adjust this to provide more specific error details if needed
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


    public function updateRecordingUrl()
    {
        return "Hello";
    }
}

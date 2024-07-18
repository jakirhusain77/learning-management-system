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
use Modules\Student\Entities\Student;
use Modules\StudentBookACall\Emails\CancelBookingEmail;
use Modules\StudentBookACall\Emails\CreateBookMail;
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
            // Get the logged-in student's ID
            $studentId = Auth::id();
            $userId = User::where('meeting_id', $request->userId)->value('id');

            // Extract payload from the request
            $payload = $request->all();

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
                    // Insert the data into your local database
                    $booking = new BookACallMeeting();
                    $booking->meeting_id = $responseData['data']['id']; // Assuming the ID from the third-party API response is in 'data' => 'id'
                    $booking->instructor_id = $userId; // Use userId from the request
                    $booking->event_id = $request->eventId;
                    $booking->meeting_title = $request->title ?? 'Default Title'; // Use default if not provided
                    $booking->meeting_description = $request->description ?? 'Please remember to start the recording once the meeting begins';
                    $booking->start_time = $request->startTime;
                    $booking->end_time = $request->endTime;
                    $booking->team_id = 1;
                    $booking->course_id = 1;

                    // Explicitly set the event status
                    $booking->event_status = "1";

                    // Extract the date from start_time
                    $startDateTime = new DateTime($request->startTime);
                    $booking->meeting_date = $startDateTime->format('Y-m-d');

                    $booking->meeting_status = 'ACCEPTED';
                    $booking->meeting_link = $responseData['data']['meetingUrl'] ?? 'https://meet.google.com/fxu-vrkc-ewe'; // Assuming the meeting URL is returned in the response
                    $booking->metadata = json_encode($responseData['data']['metadata'] ?? []); // Encode as JSON string
                    $booking->student_id = $studentId; // Assign logged-in student's ID
                    $booking->attendeeTimeZone = $responseData['data']['attendeeTimeZone'];
                    $booking->adminTimeZone = $responseData['data']['adminTimeZone'] ?? "Asia/Kolkata";

                    $booking->save();

                    // Calculate the difference between start_time and end_time
                    $startTime = Carbon::parse($request->startTime);
                    $endTime = Carbon::parse($request->endTime);
                    $durationInMinutes = $startTime->diffInMinutes($endTime);

                    // Format duration in hours and minutes
                    $duration = '';
                    if ($durationInMinutes >= 60) {
                        $hours = intdiv($durationInMinutes, 60);
                        $minutes = $durationInMinutes % 60;
                        $duration = sprintf('%d hour%s %d minute%s', $hours, $hours === 1 ? '' : 's', $minutes, $minutes === 1 ? '' : 's');
                    } else {
                        $duration = sprintf('%d minute%s', $durationInMinutes, $durationInMinutes === 1 ? '' : 's');
                    }

                    // Convert start_time and end_time to respective time zones
                    $startTimeInstructor = $startTime->copy()->setTimezone($booking->adminTimeZone);
                    $endTimeInstructor = $endTime->copy()->setTimezone($booking->adminTimeZone);
                    $startTimeStudent = $startTime->copy()->setTimezone($booking->attendeeTimeZone);
                    $endTimeStudent = $endTime->copy()->setTimezone($booking->attendeeTimeZone);

                    // Format start_time and end_time
                    $startTimeFormattedInstructor = $startTimeInstructor->format('F j, Y g:i A');
                    $endTimeFormattedInstructor = $endTimeInstructor->format('F j, Y g:i A');
                    $startTimeFormattedStudent = $startTimeStudent->format('F j, Y g:i A');
                    $endTimeFormattedStudent = $endTimeStudent->format('F j, Y g:i A');

                    // Fetch instructor and student details
                    $instructor = User::find($userId);
                    $student = Student::find($studentId);

                    // Send create booking email
                    Mail::to($instructor->email)->send(new CreateBookMail(
                        $booking,
                        $instructor,
                        $student,
                        $startTimeFormattedInstructor,
                        $endTimeFormattedInstructor,
                        $instructor->name,
                        $booking->adminTimeZone,
                        $booking->meeting_link,
                        $duration
                    ));
                    Mail::to($student->email)->send(new CreateBookMail(
                        $booking,
                        $instructor,
                        $student,
                        $startTimeFormattedStudent,
                        $endTimeFormattedStudent,
                        $student->name,
                        $booking->attendeeTimeZone,
                        $booking->meeting_link,
                        $duration
                    ));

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
                Log::error('Failed to create booking: ' . $response->body());
                return response()->json(['error' => 'Failed to create booking', 'details' => $response->body()], $response->status());
            }
        } catch (\Exception $e) {
            // Log the exception
            Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong', 'details' => $e->getMessage()], 500);
        }
    }


    /**
     * function to edit the booking
     */

    public function editBooking(Request $request, $bookingId)
    {
        try {
            // Extract payload from request
            $payload = $request->all();

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for update
            $apiEndpoint = $baseApiUrl . 'bookings/' . $bookingId;

            // Send the PUT request with headers
            $response = Http::put($apiEndpoint, $payload);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();

                \Log::info('API response:', ['data' => $responseData]);

                $booking = $responseData['data'];

                // Update the booking in your local database
                $bookingModel = BookACallMeeting::where('meeting_id', $booking['id'])->first();
                if ($bookingModel) {
                    // Check if start_time and end_time are available
                    if (isset($request->startTime) && isset($request->endTime)) {
                        // Calculate the difference between start_time and end_time
                        $startTime = Carbon::parse($request->startTime);
                        $endTime = Carbon::parse($request->endTime);
                        $durationInMinutes = $startTime->diffInMinutes($endTime);

                        // Format duration in hours and minutes
                        $duration = '';
                        if ($durationInMinutes >= 60) {
                            $hours = intdiv($durationInMinutes, 60);
                            $minutes = $durationInMinutes % 60;
                            $duration = sprintf('%d hour%s %d minute%s', $hours, $hours === 1 ? '' : 's', $minutes, $minutes === 1 ? '' : 's');
                        } else {
                            $duration = sprintf('%d minute%s', $durationInMinutes, $durationInMinutes === 1 ? '' : 's');
                        }

                        // Check if timezones are available
                        if (isset($booking['adminTimeZone']) && isset($booking['attendeeTimeZone'])) {
                            // Convert start_time and end_time to respective time zones
                            $startTimeInstructor = $startTime->copy()->setTimezone($booking['adminTimeZone']);
                            $endTimeInstructor = $endTime->copy()->setTimezone($booking['adminTimeZone']);
                            $startTimeStudent = $startTime->copy()->setTimezone($booking['attendeeTimeZone']);
                            $endTimeStudent = $endTime->copy()->setTimezone($booking['attendeeTimeZone']);

                            // Format start_time and end_time
                            $startTimeFormattedInstructor = $startTimeInstructor->format('F j, Y g:i A');
                            $endTimeFormattedInstructor = $endTimeInstructor->format('F j, Y g:i A');
                            $startTimeFormattedStudent = $startTimeStudent->format('F j, Y g:i A');
                            $endTimeFormattedStudent = $endTimeStudent->format('F j, Y g:i A');

                            $instructor = User::find($bookingModel->instructor_id);
                            $student = Student::find($bookingModel->student_id);

                            if ($instructor && $student) {
                                // Update booking details
                                $bookingModel->update([
                                    'start_time' => $request->startTime ?? $bookingModel->start_time,
                                    'end_time' => $request->endTime ?? $bookingModel->end_time,
                                    'meeting_date' => Carbon::parse($request->startTime)->toDateString()
                                    // Add other fields that need to be updated
                                ]);

                                // Check if meeting_link is available
                                $meetingLink = $booking['meeting_link'] ?? 'No meeting link provided';

                                // Send email to instructor and student
                                Mail::to($instructor->email)->send(new RescheduleBookingEmail(
                                    $booking,
                                    $instructor,
                                    $student,
                                    $startTimeFormattedInstructor,
                                    $endTimeFormattedInstructor,
                                    $instructor->name,
                                    $booking['adminTimeZone'],
                                    $meetingLink,
                                    $duration
                                ));

                                Mail::to($student->email)->send(new RescheduleBookingEmail(
                                    $booking,
                                    $instructor,
                                    $student,
                                    $startTimeFormattedStudent,
                                    $endTimeFormattedStudent,
                                    $student->name,
                                    $booking['attendeeTimeZone'],
                                    $meetingLink,
                                    $duration
                                ));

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
                    // Calculate the difference between start_time and end_time
                    $startTime = Carbon::parse($booking->startTime);
                    $endTime = Carbon::parse($booking->endTime);
                    $durationInMinutes = $startTime->diffInMinutes($endTime);

                    // Format duration in hours and minutes
                    $duration = '';
                    if ($durationInMinutes >= 60) {
                        $hours = intdiv($durationInMinutes, 60);
                        $minutes = $durationInMinutes % 60;
                        $duration = sprintf('%d hour%s %d minute%s', $hours, $hours === 1 ? '' : 's', $minutes, $minutes === 1 ? '' : 's');
                    } else {
                        $duration = sprintf('%d minute%s', $durationInMinutes, $durationInMinutes === 1 ? '' : 's');
                    }

                    // Convert start_time and end_time to respective time zones
                    $startTimeInstructor = $startTime->copy()->setTimezone($booking->adminTimeZone);
                    $endTimeInstructor = $endTime->copy()->setTimezone($booking->adminTimeZone);
                    $startTimeStudent = $startTime->copy()->setTimezone($booking->attendeeTimeZone);
                    $endTimeStudent = $endTime->copy()->setTimezone($booking->attendeeTimeZone);

                    // Format start_time and end_time
                    $startTimeFormattedInstructor = $startTimeInstructor->format('F j, Y g:i A');
                    $endTimeFormattedInstructor = $endTimeInstructor->format('F j, Y g:i A');
                    $startTimeFormattedStudent = $startTimeStudent->format('F j, Y g:i A');
                    $endTimeFormattedStudent = $endTimeStudent->format('F j, Y g:i A');

                    // Fetch instructor and student details
                    $instructor = User::find($booking->instructor_id);
                    $student = Student::find($booking->student_id);

                    // Send cancellation email
                    Mail::to($instructor->email)->send(new CancelBookingEmail(
                        $booking,
                        $instructor,
                        $student,
                        $startTimeFormattedInstructor,
                        $endTimeFormattedInstructor,
                        $instructor->name,
                        $booking->adminTimeZone,
                        $booking->meeting_link,
                        $duration
                    ));
                    Mail::to($student->email)->send(new CancelBookingEmail(
                        $booking,
                        $instructor,
                        $student,
                        $startTimeFormattedStudent,
                        $endTimeFormattedStudent,
                        $student->name,
                        $booking->attendeeTimeZone,
                        $booking->meeting_link,
                        $duration
                    ));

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

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for update
            $apiEndpoint = $baseApiUrl . 'bookings/' . $bookingId;

            // Send the PUT request with headers
            $response = Http::put($apiEndpoint, $payload);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();

                \Log::info('API response:', ['data' => $responseData]);

                $booking = $responseData['data'];

                // Update the booking in your local database
                $bookingModel = BookACallMeeting::where('meeting_id', $booking['id'])->first();
                if ($bookingModel) {
                    // Check if start_time and end_time are available
                    if (isset($request->startTime) && isset($request->endTime)) {
                        // Calculate the difference between start_time and end_time
                        $startTime = Carbon::parse($request->startTime);
                        $endTime = Carbon::parse($request->endTime);
                        $durationInMinutes = $startTime->diffInMinutes($endTime);

                        // Format duration in hours and minutes
                        $duration = '';
                        if ($durationInMinutes >= 60) {
                            $hours = intdiv($durationInMinutes, 60);
                            $minutes = $durationInMinutes % 60;
                            $duration = sprintf('%d hour%s %d minute%s', $hours, $hours === 1 ? '' : 's', $minutes, $minutes === 1 ? '' : 's');
                        } else {
                            $duration = sprintf('%d minute%s', $durationInMinutes, $durationInMinutes === 1 ? '' : 's');
                        }

                        // Check if timezones are available
                        if (isset($booking['adminTimeZone']) && isset($booking['attendeeTimeZone'])) {
                            // Convert start_time and end_time to respective time zones
                            $startTimeInstructor = $startTime->copy()->setTimezone($booking['adminTimeZone']);
                            $endTimeInstructor = $endTime->copy()->setTimezone($booking['adminTimeZone']);
                            $startTimeStudent = $startTime->copy()->setTimezone($booking['attendeeTimeZone']);
                            $endTimeStudent = $endTime->copy()->setTimezone($booking['attendeeTimeZone']);

                            // Format start_time and end_time
                            $startTimeFormattedInstructor = $startTimeInstructor->format('F j, Y g:i A');
                            $endTimeFormattedInstructor = $endTimeInstructor->format('F j, Y g:i A');
                            $startTimeFormattedStudent = $startTimeStudent->format('F j, Y g:i A');
                            $endTimeFormattedStudent = $endTimeStudent->format('F j, Y g:i A');

                            $instructor = User::find($bookingModel->instructor_id);
                            $student = Student::find($bookingModel->student_id);

                            if ($instructor && $student) {
                                // Update booking details
                                $bookingModel->update([
                                    'start_time' => $request->startTime ?? $bookingModel->start_time,
                                    'end_time' => $request->endTime ?? $bookingModel->end_time,
                                    'meeting_date' => Carbon::parse($request->startTime)->toDateString()
                                    // Add other fields that need to be updated
                                ]);

                                // Check if meeting_link is available
                                $meetingLink = $booking['meeting_link'] ?? 'No meeting link provided';

                                // Send email to instructor and student
                                Mail::to($instructor->email)->send(new RescheduleBookingEmail(
                                    $booking,
                                    $instructor,
                                    $student,
                                    $startTimeFormattedInstructor,
                                    $endTimeFormattedInstructor,
                                    $instructor->name,
                                    $booking['adminTimeZone'],
                                    $meetingLink,
                                    $duration
                                ));

                                Mail::to($student->email)->send(new RescheduleBookingEmail(
                                    $booking,
                                    $instructor,
                                    $student,
                                    $startTimeFormattedStudent,
                                    $endTimeFormattedStudent,
                                    $student->name,
                                    $booking['attendeeTimeZone'],
                                    $meetingLink,
                                    $duration
                                ));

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




    // public function editBookingInstructor(Request $request, $bookingId)
    // {
    //     // Define the URL of the third-party API endpoint
    //     $meetingApiBaseUrl = env('MEETING_API_BASE_URL');
    //     $url = "{$meetingApiBaseUrl}bookings/{$bookingId}";

    //     // Prepare the payload you need to send
    //     $payload = $request->all();

    //     // Ensure that the payload contains all required fields
    //     Log::info('Payload:', $payload);

    //     try {
    //         // Add the authorization token if required
    //         $apiKey = env('API_KEY'); // Replace with the actual key or token if required

    //         // Send the HTTP request to the third-party API with authentication
    //         $response = Http::withHeaders([
    //             'Authorization' => "Bearer {$apiKey}"
    //         ])->put($url, $payload);

    //         // Log the request and response for troubleshooting
    //         Log::info('Request to third-party API', ['url' => $url, 'payload' => $payload]);
    //         Log::info('Response from third-party API', ['response' => $response->json(), 'status' => $response->status()]);

    //         // Handle the response
    //         if ($response->successful()) {
    //             // Return a success response
    //             return response()->json([
    //                 'success' => true,
    //                 'message' => 'Record updated successfully.',
    //                 'data' => $response->json(),
    //             ]);
    //         } else {
    //             // Handle the error
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Failed to update the record.',
    //                 'error' => $response->json(),
    //             ], $response->status());
    //         }
    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'An error occurred while updating the record.',
    //             'error' => $e->getMessage(),
    //         ], 500);
    //     }
    // }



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
}

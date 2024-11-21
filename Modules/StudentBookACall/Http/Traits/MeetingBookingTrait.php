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
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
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
            $payload = $request->all();
            $startTime = Carbon::parse($request->startTime, $request->timeZone)->setTimezone('UTC');
            $endTime = Carbon::parse($request->endTime, $request->timeZone)->setTimezone('UTC');

            $request->merge([
                'startTime' => $startTime->format('Y-m-d\TH:i:s\Z'),
                'endTime' => $endTime->format('Y-m-d\TH:i:s\Z')
            ]);

            // Get the logged-in student
            $student = Auth::user();

            // Extract instructor ID
            $user = User::where('meeting_id', $request->userId)->select('id', 'full_name', 'meeting_id')->first();

            // Extract payload from the request and add student details
            $payload['student_name'] = $student->full_name;
            $payload['student_email'] = $student->email;
            $payload['student_phone'] = $student->phone;

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');
            $apiEndpoint = $baseApiUrl . 'bookings';

            // Send the POST request with headers
            $response = Http::post($apiEndpoint, $payload);

            // Handle the response
            if ($response->successful()) {
                $responseData = $response->json();

                if (isset($responseData['data']['id'])) {
                    // Retrieve course name based on type
                    $course_name = $request->type == 'package'
                        ? Package::where('id', $request->courseId)->pluck('name')->first()
                        : Course::where('id', $request->courseId)->pluck('course_name')->first();

                    // Check if request has 'courseId' and process batch IDs
                    if ($request->has('courseId')) {

                        $batchIds = Enrollment::where('student_id', $student->id)
                            ->where('course_id', $request->courseId)
                            ->pluck('batch_id')
                            ->unique()
                            ->toArray();
                        if (!empty($batchIds)) {
                            // Fetch batch names corresponding to the batch IDs
                            $batches = CourseBatch::whereIn('id', $batchIds)
                                ->get(['id', 'batch_date']);

                            // Prepare batch ID and batch name as comma-separated strings
                            $batchIdString = $batches->pluck('id')->implode(',');
                            $batchNameString = $batches->pluck('batch_date')->implode(',');
                        }
                    }

                    // Create new payload to be sent
                    $newPayload = [
                        'meeting_id' => $responseData['data']['id'],
                        'event_id' => $request->eventId,
                        'meeting_title' => $responseData['data']['title'],
                        'meeting_description' => $request->description,
                        'start_time' => $startTime->format('Y-m-d H:i:s'),
                        'end_time' => $endTime->format('Y-m-d H:i:s'),
                        'event_status' => "1",
                        'meeting_date' => Carbon::parse($request->startTime)->format('Y-m-d'),
                        'meeting_status' => 'ACCEPTED',
                        'meeting_link' => $responseData['data']['meetingUrl'],
                        'metadata' => $responseData['data']['metadata'],
                        'student_id' => $student->id,
                        'attendeeTimeZone' => $responseData['data']['attendeeTimeZone'],
                        'adminTimeZone' => $responseData['data']['adminTimeZone'],
                        'studentResponses' => $responseData['data']['responses'],
                        'course_id' => $request->courseId,
                        'instructor_id' => $user->meeting_id,
                        'instructor_name' => $user->full_name,
                        'student_name' => $student->full_name,
                        'student_email' => $student->email,
                        'student_phone' => $student->phone,
                        'channel_id' => 1,
                        'course_name' => $course_name,
                        'team_id' => $request->teamId,
                        'type' => $request->type,
                        'batch_id' => $batchIdString ?? null,
                        'batch_name' => $batchNameString ?? null
                    ];

                    $bookACallAPI = env('BOOK_A_CALL_API');
                    $bookACallApiEndPoint = $bookACallAPI . 'booking/create';

                    // Send the POST request with the new payload
                    $bookACallResponse = Http::post($bookACallApiEndPoint, $newPayload);

                    if ($bookACallResponse->successful()) {
                        $booking = $bookACallResponse->json()['data'];

                        if (isset($booking['id'])) {
                            $booking['start_time'] = Carbon::parse($booking['start_time'], 'UTC')->setTimezone($booking['attendeeTimeZone'])->format('Y-m-d H:i:s');
                            $booking['end_time'] = Carbon::parse($request->endTime, 'UTC')->setTimezone($booking['attendeeTimeZone'])->format('Y-m-d H:i:s');
                            $courseTitle = Course::where('id', $booking['course_id'])->value('course_name');
                            $booking['course_name'] = $courseTitle;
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
                        Log::error('Failed to create booking in BookACall API: ' . $bookACallResponse->body());

                        $responseData = $bookACallResponse->json();

                        if (isset($responseData['status']) && $responseData['status'] == 'error') {
                            return response()->json([
                                'status' => 'error',
                                'data' => [],
                                'message' => $responseData['message'] ?? 'Unknown error occurred.',
                            ], 422);
                        }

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
                Log::error('Failed to create booking in initial API: ' . $response->body());

                $responseData = $response->json();

                if (isset($responseData['status']) && $responseData['status'] == 'error') {
                    return response()->json([
                        'status' => 'error',
                        'data' => [],
                        'message' => $responseData['message'] ?? 'Unknown error occurred.',
                    ], 422);
                }

                return response()->json([
                    'error' => 'Failed to create booking.',
                    'status' => 'error'
                ], $response->status());
            }
        } catch (\Exception $e) {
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
            // Extract payload and handle time zone conversion
            $payload = $request->all();
            $adminTimeZone = $request->has('adminTimeZone') ? $request->adminTimeZone : $request->timeZone;

            $startTime = Carbon::parse($request->startTime, $adminTimeZone)->setTimezone('UTC');
            $endTime = Carbon::parse($request->endTime, $adminTimeZone)->setTimezone('UTC');

            $request->merge([
                'startTime' => $startTime->format('Y-m-d\TH:i:s\Z'),
                'endTime' => $endTime->format('Y-m-d\TH:i:s\Z')
            ]);

            // Get base API URL and create endpoint
            $baseApiUrl = env('MEETING_API_BASE_URL');
            $apiEndpoint = "{$baseApiUrl}bookings/{$bookingId}";

            // Send PUT request to update booking
            $response = Http::put($apiEndpoint, $payload);

            if (!$response->successful()) {
                Log::error('Error occurred while updating meeting. Response body: ' . $response->body());

                $responseData = $response->json();

                if (isset($responseData['status']) && $responseData['status'] == 'error') {
                    return response()->json([
                        'status' => 'error',
                        'data' => [],
                        'message' => $responseData['message'] ?? 'Unknown error occurred.',
                    ], 422);
                }

                return response()->json([
                    'message' => $response['message'],
                    'status' => $response['status']
                ], $response->status());
            }

            // Handle successful response
            $booking = $response->json('data');

            if (!$booking['id']) {
                return response()->json([
                    'message' => $response['message'],
                    'status' => $response['status']
                ], $response->status());
            }

            $newPayload = [
                'start_time' => $startTime->format('Y-m-d H:i:s'),
                'end_time' => $endTime->format('Y-m-d H:i:s'),
                'attendeeTimeZone' => $booking['attendeeTimeZone'],
                'adminTimeZone' => $booking['adminTimeZone'],
                'student_comment' => $request->student_comment

            ];

            // Update booking in BookACall API
            $bookACallApiEndPoint = env('BOOK_A_CALL_API') . 'booking/edit/' . $booking['id'];
            $bookACallResponse = Http::put($bookACallApiEndPoint, $newPayload);

            if (!$bookACallResponse->successful()) {
                Log::error('Failed to update booking in BookACall API: ' . $bookACallResponse->body());

                $responseData = $bookACallResponse->json();

                if (isset($responseData['status']) && $responseData['status'] == 'error') {
                    return response()->json([
                        'status' => 'error',
                        'data' => [],
                        'message' => $responseData['message'] ?? 'Unknown error occurred.',
                    ], 422);
                }

                return response()->json([
                    'message' => $response['message'],
                    'status' => $response['status']
                ], $response->status());
            }

            // Prepare response data
            $updatedBooking = $bookACallResponse->json('data');

            if (!$updatedBooking['id']) {
                return response()->json([
                    'message' => $response['message'],
                    'status' => $response['status']
                ], $response->status());
            }

            $meetingDuration = Carbon::parse($request->startTime)->diffInMinutes(Carbon::parse($request->endTime));
            $courseTitle = Course::where('id', $updatedBooking['course_id'])->value('course_name');
            $user = User::where('meeting_id', $updatedBooking['instructor_id'])->first();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'meeting_id' => $updatedBooking['meeting_id'],
                    'instructor_name' => $user->full_name,
                    'instructor_email' => $user->email,
                    'instructor_phone' => $user->phone,
                    'meeting_title' => $updatedBooking['meeting_title'],
                    'meeting_link' => $updatedBooking['meeting_link'],
                    'meeting_description' => $updatedBooking['meeting_description'],
                    'meeting_start_time' => Carbon::parse($updatedBooking['start_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'meeting_end_time' => Carbon::parse($updatedBooking['end_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'meeting_date' => $updatedBooking['meeting_date'],
                    'meeting_duration' => $meetingDuration,
                    'meeting_status' => $updatedBooking['meeting_status'],
                    'attendeeTimeZone' => $updatedBooking['attendeeTimeZone'],
                    'adminTimeZone' => $updatedBooking['adminTimeZone'],
                    'time_zone' => $updatedBooking['attendeeTimeZone'],
                    'id' => $updatedBooking['event_id'],
                    'start_time' => Carbon::parse($updatedBooking['start_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'end_time' => Carbon::parse($updatedBooking['end_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'student_feedback' => $updatedBooking['student_comment'],
                    'feedback_status' => !empty($updatedBooking['student_comment']) ? 'Yes' : 'No',
                    'team_id' => $updatedBooking['team_id'],
                    'team_title' => $updatedBooking['teamTitle'] ?? 'Class and Academic',
                    'course_id' => $updatedBooking['course_id'],
                    'course_name' => $courseTitle,

                    'event_status' => $updatedBooking['event_status']
                ],
                'message' => 'Meeting has been rescheduled'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to reschedule booking.'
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

    /**
     * function to cancel Booking
     */

    public function cancelBooking(Request $request, $bookingId)
    {
        try {

            $bookACallAPI = env('BOOK_A_CALL_API');

            // Append the endpoint to the base URL for creating a booking
            $bookACallApiEndPoint = $bookACallAPI . "booking/{$bookingId}/cancel";

            // Send the POST request with the new payload
            $bookACallResponse = Http::post($bookACallApiEndPoint, $request->all());

            if (!$bookACallResponse->successful()) {
                // If the booking is not found in your local database, return an error response
                $statusCode = $bookACallResponse->status();
                return response()->json([
                    'data' => [],
                    'status' => 'error',
                    'message' => 'Failed to cancel the booking'
                ], $statusCode);
            }

            // Return a success response
            return response()->json([
                'data' => [],
                'status' => 'success',
                'message' => 'Booking has been cancelled'
            ], 200);
        } catch (\Exception $e) {
            // Log any exceptions that occur
            Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json([
                'data' => [],
                'status' => 'error',
                'message' => 'Failed to cancel the booking'
            ], 500);
        }
    }


    public function editBookingInstructor(Request $request, $bookingId)
    {
        try {
            // Extract payload and handle time zone conversion
            $payload = $request->all();
            $adminTimeZone = $request->has('adminTimeZone') ? $request->adminTimeZone : $request->timeZone;

            $startTime = Carbon::parse($request->startTime, $adminTimeZone)->setTimezone('UTC');
            $endTime = Carbon::parse($request->endTime, $adminTimeZone)->setTimezone('UTC');

            $request->merge([
                'startTime' => $startTime->format('Y-m-d\TH:i:s\Z'),
                'endTime' => $endTime->format('Y-m-d\TH:i:s\Z')
            ]);

            // Get base API URL and create endpoint
            $baseApiUrl = env('MEETING_API_BASE_URL');
            $apiEndpoint = "{$baseApiUrl}bookings/{$bookingId}";

            // Send PUT request to update booking
            $response = Http::put($apiEndpoint, $payload);

            if (!$response->successful()) {
                Log::error('Error occurred while updating meeting. Response body: ' . $response->body());
                return response()->json([
                    'message' => $response['message'],
                    'status' => $response['status']
                ], $response->status());
            }

            // Handle successful response
            $booking = $response->json('data');

            if (!$booking['id']) {
                return response()->json([
                    'message' => $response['message'],
                    'status' => $response['status']
                ], $response->status());
            }

            $newPayload = [
                'start_time' => $startTime->format('Y-m-d H:i:s'),
                'end_time' => $endTime->format('Y-m-d H:i:s'),
                'attendeeTimeZone' => $booking['attendeeTimeZone'],
                'adminTimeZone' => $booking['adminTimeZone'],
                'instructor_comment' => $request->instructor_comment
            ];

            // Update booking in BookACall API
            $bookACallApiEndPoint = env('BOOK_A_CALL_API') . 'instructor/booking/edit/' . $booking['id'];
            $bookACallResponse = Http::put($bookACallApiEndPoint, $newPayload);

            if (!$bookACallResponse->successful()) {
                Log::error('Failed to update booking in BookACall API: ' . $bookACallResponse->body());
                return response()->json([
                    'message' => $response['message'],
                    'status' => $response['status']
                ], $response->status());
            }

            // Prepare response data
            $updatedBooking = $bookACallResponse->json('data');

            if (!$updatedBooking['id']) {
                return response()->json([
                    'message' => $response['message'],
                    'status' => $response['status']
                ], $response->status());
            }

            $meetingDuration = Carbon::parse($request->startTime)->diffInMinutes(Carbon::parse($request->endTime));
            $user = User::where('meeting_id', $updatedBooking['instructor_id'])->first();
            $courseTitle = Course::where('id', $updatedBooking['course_id'])->value('course_name');

            return response()->json([
                'status' => 'success',
                'data' => [
                    'meeting_id' => $updatedBooking['meeting_id'],
                    'instructor_name' => $user->full_name,
                    'instructor_email' => $user->email,
                    'instructor_phone' => $user->phone,
                    'meeting_title' => $updatedBooking['meeting_title'],
                    'meeting_link' => $updatedBooking['meeting_link'],
                    'meeting_description' => $updatedBooking['meeting_description'],
                    'meeting_start_time' => Carbon::parse($updatedBooking['start_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'meeting_end_time' => Carbon::parse($updatedBooking['end_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'meeting_date' => $updatedBooking['meeting_date'],
                    'meeting_duration' => $meetingDuration,
                    'meeting_status' => $updatedBooking['meeting_status'],
                    'attendeeTimeZone' => $updatedBooking['attendeeTimeZone'],
                    'adminTimeZone' => $updatedBooking['adminTimeZone'],
                    'time_zone' => $updatedBooking['attendeeTimeZone'],
                    'id' => $updatedBooking['event_id'],
                    'start_time' => Carbon::parse($updatedBooking['start_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'end_time' => Carbon::parse($updatedBooking['end_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'student_feedback' => $updatedBooking['student_comment'],
                    'feedback_status' => !empty($updatedBooking['student_comment']) ? 'Yes' : 'No',
                    'team_id' => $updatedBooking['team_id'],
                    'team_title' => $updatedBooking['teamTitle'] ?? 'Class and Academic',
                    'course_id' => $updatedBooking['course_id'],
                    'course_name' => $courseTitle,
                    'event_status' => $updatedBooking['event_status']
                ],
                'message' => 'Meeting has been rescheduled'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to reschedule booking.'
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
            if (!$response->successful()) {
                Log::error('Error occurred while updating meeting. Response body: ' . $response->body());
                return response()->json([
                    'message' => 'This slots is not available for booking, please try for another time slot.',
                    'status' => 'success'
                ], $response->status());
            }

            // Handle successful response
            $booking = $response->json('data');
            Log::info($booking['id']);
            if (!$booking['id']) {
                return response()->json([
                    'message' => $response['message'],
                    'status' => $response['status']
                ], $response->status());
            }

            $newPayload = [
                'start_time' => $request->startTime,
                'end_time' => $request->endTime,
                'attendeeTimeZone' => $booking['attendeeTimeZone'],
                'adminTimeZone' => $booking['adminTimeZone'],
                'instructor_id' => $booking['userId'],
                'student_comment' => $request->student_comment
            ];

            // Update booking in BookACall API
            $bookACallApiEndPoint = env('BOOK_A_CALL_API') . 'student/team/reschedule/' . $booking['id'];
            $bookACallResponse = Http::put($bookACallApiEndPoint, $newPayload);

            if (!$bookACallResponse->successful()) {
                Log::error('Failed to update booking in BookACall API: ' . $bookACallResponse->body());
                return response()->json([
                    'message' => 'This slots is not available for booking, please try for another time slot.',
                    'status' => 'success'
                ], $response->status());
            }

            // Prepare response data
            $updatedBooking = $bookACallResponse->json('data');

            if (!$updatedBooking['id']) {
                return response()->json([
                    'message' => $response['message'],
                    'status' => $response['status']
                ], $response->status());
            }

            $meetingDuration = Carbon::parse($request->startTime)->diffInMinutes(Carbon::parse($request->endTime));
            $courseTitle = Course::where('id', $updatedBooking['course_id'])->value('course_name');
            $user = User::where('meeting_id', $updatedBooking['instructor_id'])->first();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'meeting_id' => $updatedBooking['meeting_id'],
                    'instructor_name' => $user->full_name,
                    'instructor_email' => $user->email,
                    'instructor_phone' => $user->phone,
                    'meeting_title' => $updatedBooking['meeting_title'],
                    'meeting_link' => $updatedBooking['meeting_link'],
                    'meeting_description' => $updatedBooking['meeting_description'],
                    'meeting_start_time' => Carbon::parse($updatedBooking['start_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'meeting_end_time' => Carbon::parse($updatedBooking['end_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'meeting_date' => Carbon::parse($request->startTime)->format('Y-m-d'),
                    'meeting_duration' => $meetingDuration,
                    'meeting_status' => $updatedBooking['meeting_status'],
                    'attendeeTimeZone' => $updatedBooking['attendeeTimeZone'],
                    'adminTimeZone' => $updatedBooking['adminTimeZone'],
                    'time_zone' => $updatedBooking['attendeeTimeZone'],
                    'id' => $updatedBooking['event_id'],
                    'start_time' => Carbon::parse($updatedBooking['start_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'end_time' => Carbon::parse($updatedBooking['end_time'], 'UTC')->setTimezone($updatedBooking['attendeeTimeZone'])->format('Y-m-d H:i:s'),
                    'student_feedback' => $updatedBooking['student_comment'],
                    'feedback_status' => !empty($updatedBooking['student_comment']) ? 'Yes' : 'No',
                    'team_id' => $updatedBooking['team_id'],
                    'team_title' => $updatedBooking['teamTitle'] ?? 'Class and Academic',
                    'course_id' => $updatedBooking['course_id'],
                    'course_name' => $courseTitle,
                    'event_status' => $updatedBooking['event_status']
                ],
                'message' => 'Meeting has been rescheduled'
            ], 200);
        } catch (\Exception $e) {
            // Handle exceptions
            Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}

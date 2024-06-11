<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Helpers\TimezoneHelper;
use Modules\StudentBookACall\Jobs\MeetingsCsvExportJob;
use Modules\StudentBookACall\Transformers\MeetingResource;
use Modules\StudentBookACall\Transformers\PersonalMeetingResource;

trait MeetingBookingTrait
{
  public function createBooking(Request $request)
    {
        $studentId = Auth::user()->id;
        try {
            $apiKey = env('API_KEY');
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');
            $requestData = $request->all();
            $requestData = array_merge($requestData, ['metadata' => (object) []]);
            $requestData = array_merge($requestData, ['status' => "ACCEPTED"]);

            $location = [
                "value"=> "integrations:google:meet",
                "optionValue"=> "integrations:google:meet"
            ];
            $requestData['responses'] += ['location' => $location];

            $response = Http::withHeaders([])->post($meetingApiBaseUrl . 'bookings?apiKey=' . $apiKey, $requestData);

            if ($response->successful()) {
                $responseData = $response->json();
                $instructor_id = User::where('meeting_id', $responseData['userId'])->pluck('id')->first();
                $meetingId = $responseData['id'];
                $title = $responseData['title'];
                $description = $responseData['description'];
                $startTime = $responseData['startTime'];
                $endTime = $responseData['endTime'];
                $eventTypeId = $responseData['eventTypeId'];
                $status = $responseData['status'];
                $bookData = BookACallMeeting::create([
                    'meeting_id' => $meetingId,
                    'meeting_title' => $title,
                    'event_id' => $eventTypeId,
                    'meeting_date' => date('Y-m-d', strtotime($startTime)),
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'meeting_status' => $status,
                    'meeting_link' => $responseData['references'][0]['meetingUrl'] ?? null,
                    'meeting_description' => $description ?? null,
                    'student_id' => $studentId,
                    'student_option' => '',
                    'instructor_id' => $instructor_id,
                    'instructor_option' => '',
                    'team_id' => $request->team_id,
                    'course_id' => $request->course_id

                ]);
                return response()->json([
                    'status' => 'success',
                    'data' => $bookData,
                    'message' => 'Booking has been created'
                ], 200);
            } else {
                $errorCode = $response->status();
                $errorBody = $response->json();

                if (isset($errorBody['message'])) {
                    $errorMessage = $errorBody['message'];

                    switch ($errorMessage) {
                        case 'no_available_users_found_error':
                            return response()->json([
                                'data' => [],
                                'status' => 400,
                                'message' => 'No available User Found in this time slot'
                            ], 400);
                        case "custom in 'responses': {phone}invalid_number":
                            return response()->json([
                                'data' => [],
                                'status' => 400,
                                'message' => 'Invalid phone number, please enter a valid phone number'
                            ], 400);
                        default:
                            \Log::error('Error occurred while creating meeting. Response body: ' . json_encode($errorBody));
                            return response()->json([
                                'data' => [],
                                'status' => $errorCode,
                                'message' => 'Something went wrong. Try again later.'
                            ], $errorCode);
                    }
                } else {
                    \Log::error('Error occurred while creating meeting. Response body: ' . json_encode($errorBody));
                    return response()->json(['error' => 'Something went wrong'], $errorCode);
                }
            }
        } catch (\Exception $e) {
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }



    public function editBooking(Request $request, $bookingId)
    {
        try {
            $apiKey = env('API_KEY');
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');
            $studentId = Auth::user()->id;

            $requestData = [
                "startTime" => $request->startTime,
                "endTime" => $request->endTime
            ];

            $response = Http::patch("{$meetingApiBaseUrl}bookings/{$bookingId}?apiKey={$apiKey}", $requestData);

            if ($response->successful()) {
                $responseData = $response->json()['booking'];

                // Extract relevant data
                $meetingId = $responseData['id'];
                $startTime = $responseData['startTime'];
                $endTime = $responseData['endTime'];
                $status = $responseData['status'];

                // Update database record
                BookACallMeeting::where('meeting_id', $meetingId)
                    ->where('student_id', $studentId)
                    ->update([
                        'meeting_date' => date('Y-m-d', strtotime($startTime)),
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'meeting_status' => $status,
                    ]);

                // Return response
                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'meeting_id' => $meetingId,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'status' => $status,
                    ],
                    'message' => 'Meeting has been updated'
                ], 200);
            } else {
                // Handle unsuccessful response
                $errorCode = $response->status();
                $errorBody = $response->body();
                \Log::error('Error occurred while updating meeting. Response body: ' . $errorBody);
                return response()->json(['error' => 'Something went wrong'], $errorCode);
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }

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
            $url = env('MEETING_API_BASE_URL') . 'bookings/' . $bookingId . '?apiKey=' . env('API_KEY');

            $response = Http::delete($url);
            \Log::info($response);
            if ($response->successful()) {

                $booking = BookACallMeeting::where('meeting_id', $bookingId)->first();

                if ($booking) {
                    $booking->update(['meeting_status' => 'CANCELLED']);
                } else {
                    return response()->json([
                        'data' => [],
                        'status' => 'error',
                        'message' => 'Cannot Cancel the Booking'
                    ], 200);
                }

                return response()->json([
                    'data' => [],
                    'status' => 'success',
                    'message' => 'Booking has been cancelled'
                ], 200);
            } else {
                $statusCode = $response->status();
                if ($statusCode === 404) {
                    return response()->json(['error' => 'Booking not found'], $statusCode);
                } else {
                    return response()->json([
                        'data' => [],
                        'status' => $statusCode,
                        'message' => 'Failed to cancel booking'
                    ], 200);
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
            $apiKey = env('API_KEY');
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

            // Log the incoming request data
            \Log::info('Request data:', $request->all());

            $requestData = [
                "startTime" => $request->startTime,
                "endTime" => $request->endTime
            ];

            $response = Http::patch("{$meetingApiBaseUrl}bookings/{$bookingId}?apiKey={$apiKey}", $requestData);

            if ($response->successful()) {
                $responseData = $response->json();
                if (isset($responseData['booking'])) {
                    $booking = $responseData['booking'];

                    // Log the API response data
                    \Log::info('API response data:', $booking);

                    $meetingId = $booking['id'];
                    $startTime = $booking['startTime'];
                    $endTime = $booking['endTime'];
                    $status = $booking['status'];

                    // Update database record
                    $updateResult = BookACallMeeting::where('meeting_id', $meetingId)
                        ->update([
                            'meeting_date' => date('Y-m-d', strtotime($startTime)),
                            'start_time' => $startTime,
                            'end_time' => $endTime,
                            'meeting_status' => $status,
                        ]);

                    // Check if update was successful
                    if ($updateResult) {
                        return response()->json([
                            'status' => 'success',
                            'data' => [
                                'meeting_id' => $meetingId,
                                'start_time' => $startTime,
                                'end_time' => $endTime,
                                'status' => $status,
                            ],
                            'message' => 'Meeting has been updated'
                        ], 200);
                    } else {
                        \Log::error('Database update failed for meeting ID: ' . $meetingId);
                        return response()->json(['error' => 'Database update failed'], 500);
                    }
                } else {
                    \Log::error('Invalid API response structure: ' . json_encode($responseData));
                    return response()->json(['error' => 'Invalid API response structure'], 500);
                }
            } else {
                // Handle unsuccessful response
                $errorCode = $response->status();
                $errorBody = $response->body();
                \Log::error('Error occurred while updating meeting. Response body: ' . $errorBody);
                return response()->json(['error' => 'Something went wrong'], $errorCode);
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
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

}

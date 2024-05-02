<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Jobs\MeetingsCsvExportJob;
use Modules\StudentBookACall\Transformers\MeetingResource;

trait MeetingBookingTrait
{
    public function createBooking(Request $request, $studentId)
    {
        try {
            $apiKey = env('API_KEY');
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

            $requestData = $request->all();

            $requestData = array_merge($requestData, ['metadata' => (object) []]);

            $response = Http::withHeaders([
                // Add any custom headers if required
            ])->post($meetingApiBaseUrl . 'bookings?apiKey=' . $apiKey, $requestData);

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

                BookACallMeeting::create([
                    'meeting_id' => $meetingId,
                    'meeting_title' => $title,
                    'event_id' => $eventTypeId,
                    'meeting_date' => date('Y-m-d', strtotime($startTime)),
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'meeting_status' => $status,
                    'meeting_description' => $description,
                    'student_id' => $studentId,
                    'student_option' => '',
                    'instructor_id' => $instructor_id,
                    'instructor_option' => '',
                ]);
                return response()->json(['message' => 'Booking has been created'], 201);
            } else {
                // Request failed
                $errorCode = $response->status();
                $errorBody = $response->body();
                // Log response headers if available
                if ($response->collect()->has('headers')) {
                    \Log::info('Response Headers: ' . json_encode($response->collect()['headers']));
                } else {
                    \Log::info('Response Headers: N/A');
                }
                \Log::error('Error occurred while creating event. Response body: ' . $errorBody);
                return response()->json(['error' => 'Something went wrong'], $errorCode);
            }
        } catch (\Exception $e) {
            // Log any exceptions that occur
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }



    public function myMeetings(Request $request, int $userId): AnonymousResourceCollection
    {

        $rows = $request->has('rows') ? (int) $request->rows : 15;

        $total_calls = BookACallMeeting::where('instructor_id', $userId)->count();
        $passedCalls = BookACallMeeting::whereDate('meeting_date', '<', Carbon::today('Asia/Kolkata'))->where('instructor_id', $userId)->count();
        $todaysCalls = BookACallMeeting::whereDate('meeting_date', Carbon::today('Asia/Kolkata'))->where('instructor_id', $userId)->count();
        $upcomingCalls = BookACallMeeting::where('meeting_date', '>=', Carbon::tomorrow('Asia/Kolkata'))->where('instructor_id', $userId)->count();
        $cancelledCalls = BookACallMeeting::where('instructor_id', $userId)->where('meeting_status', "CANCELLED")->count();
        $missedCalls = BookACallMeeting::where('instructor_id', $userId)->where('meeting_status', "MISSED")->count();

        $request->merge(['userId' => $userId]);
        return MeetingResource::collection(
            $this->meetingRepository->allWithSearch(
                ['*'],
                ['user' => function ($query) use ($userId) {
                    $query->where('id', $userId);
                }],
                $rows
            )
        )->additional([
            'meta' => [
                'total_meeting' => $this->meetingRepository->totalMeetings([
                    'meetings' => function ($query) use ($userId) {
                        $query->where('user_id', $userId);
                    }
                ]),
                'totalCalls' => $total_calls,
                'todaysCalls' => $todaysCalls,
                'upcomingCalls' => $upcomingCalls,
                'passedCalls' => $passedCalls,
                'cancelledCalls' => $cancelledCalls,
                'missedCalls' => $missedCalls,
                'range' => $this->calculateRangeForCursor($rows)
            ],
        ]);
    }



    public function export(): JsonResponse
    {
        $request = request();

        MeetingsCsvExportJob::dispatch(
            $request?->user(),
            $request?->all()
        );


        return apiResponse('', 'Meetings CSV file exporting started');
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

            if ($response->successful()) {

                $booking = BookACallMeeting::where('meeting_id', $bookingId)->first();

                if ($booking) {
                    $booking->update(['meeting_status' => 'CANCELLED']);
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
}

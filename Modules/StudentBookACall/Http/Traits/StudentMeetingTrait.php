<?php

namespace Modules\StudentBookACall\Http\Traits;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

trait StudentMeetingTrait
{

    /**
     * Summary of studentMeetings
     * @param \Illuminate\Http\Request $request
     * @return mixed
     */
    public function studentMeetings(Request $request)
    {
        $studentId = Auth::user()->id;
        $channelId = "1";

        $request->merge(['studentId' => $studentId]);
        $request->merge(['channelId' => $channelId]);

        if (!$request->has('meeting_status')) {
            $request->merge(['meeting_status' => "upcoming_calls"]);
        }

        $payload = $request->all();
        $bookACallApiEndPoint = env('BOOK_A_CALL_API') . 'student/meetings/' . $studentId . '/' . $channelId;
        $bookACallResponse = Http::get($bookACallApiEndPoint, $payload);

        if (!$bookACallResponse->successful()) {
            Log::error('Failed to fetch bookings: ' . $bookACallResponse->body());
            return response()->json([
                'message' => 'Something went wrong, try again later.',
                'status' => 'success'
            ], $bookACallResponse->status());
        }

        return $bookACallResponse->json();
    }

    /**
     * Summary of studentDashboardMeetings
     * @param \Illuminate\Http\Request $request
     * @return mixed
     */
    public function studentDashboardMeetings(Request $request)
    {
        $studentId = Auth::user()->id;
        $channelId = "1";

        $request->merge(['studentId' => $studentId]);
        $request->merge(['channelId' => $channelId]);

        if (!$request->has('meeting_status')) {
            $request->merge(['meeting_status' => "upcoming_calls"]);
        }

        $payload = $request->all();

        $bookACallApiEndPoint = env('BOOK_A_CALL_API') . 'dashboard-meetings/' . $studentId . '/' . $channelId;

        $bookACallResponse = Http::get($bookACallApiEndPoint, $payload);

        if (!$bookACallResponse->successful()) {
            Log::error('Failed to fetch bookings: ' . $bookACallResponse->body());
            return response()->json([
                'message' => 'Something went wrong, try again later.',
                'status' => 'success'
            ], $bookACallResponse->status());
        }

        return $bookACallResponse->json();
    }

    public function getSlots(Request $request)
    {
        try {
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

            $response = Http::get(
                $meetingApiBaseUrl .
                    'slots?&eventId=' . $request->eventId .
                    '&timeZone=' .  $request->timeZone .
                    '&startDate=' .  $request->startDate .
                    '&endDate=' . $request->endDate .
                    '&delay_time=' . $request->delay_time .
                    '&buffer_time=' . $request->buffer_time
            );

            if ($response->successful()) {
                $responseData = $response->json();

                // Check if slots are available
                if (!isset($responseData['slots']) || empty($responseData['slots'])) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'No slots found'
                    ], 200);
                }

                // Return slots data
                return response()->json([
                    'status' => 'success',
                    'slots' => $responseData['slots'],
                    'message' => 'Slots fetched successfully'
                ], 200);
            } else {
                \Log::error('Failed to fetch slots: ' . $response->status());
                return response()->json(['error' => 'Failed to fetch slots'], $response->status());
            }
        } catch (\Exception $e) {
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }


    public function getTeamSlots(Request $request)
    {
        try {
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

            $response = Http::get(
                $meetingApiBaseUrl .
                    'team/slots?&eventId=' . $request->eventId .
                    '&startDate=' .  $request->startDate .
                    '&endDate=' . $request->endDate .
                    '&teamId=' .  $request->teamId .
                    '&timeZone=' .  $request->timeZone .
                    ($request->has('memberId') ? '&memberId=' . $request->memberId : '') .
                    '&delay_time=' . $request->delay_time .
                    '&buffer_time=' . $request->buffer_time

            );

            if ($response->successful()) {
                $responseData = $response->json();

                // Check if slots are available
                if (!isset($responseData['slots']) || empty($responseData['slots'])) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'No slots found'
                    ], 200);
                }

                // Return slots data
                return response()->json([
                    'status' => 'success',
                    'slots' => $responseData['slots'],
                    'message' => 'Slots fetched successfully'
                ], 200);
            } else {
                \Log::error('Failed to fetch slots: ' . $response->status());
                return response()->json(['error' => 'Failed to fetch slots'], $response->status());
            }
        } catch (\Exception $e) {
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }


    public function storeStudentReview(Request $request)
    {
        try {
            $studentId = Auth::user()->id;

            $payload = $request->all();

            $bookACallApiEndPoint = env('BOOK_A_CALL_API') . 'student/review/' . $studentId;

            $bookACallResponse = Http::post($bookACallApiEndPoint, $payload);

            if (!$bookACallResponse->successful()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Your Feedback has been Registered'
                ], 200);
            }

            if ($bookACallResponse->json()) {
                return $bookACallResponse->json();
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to submit feedback.'
            ], 500);
        }
    }


    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->studentMeetingRepository->allWithSearchWithOutPaginationCount();
        $from = 1;
        $to = min($totalRecordsCount, $rows);

        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }

            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->studentMeetingRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                $from = $totalBeforeCursor + 1;
                $to = min($totalRecordsCount, $rows + $totalBeforeCursor);
            } else {
                $totalAfterCursor = $this->studentMeetingRepository->allWithSearchCountWithPreviousPageCursor(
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
     * Function For NoShow Store
     * @param \Illuminate\Http\Request $request
     * @param mixed $bookingId
     * @return mixed
     */
    public function noShowStudent(Request $request, $bookingId)
    {
        try {
            $studentId = Auth::user()->id;

            $payload = $request->all();

            $bookACallApiEndPoint = env('BOOK_A_CALL_API') . 'no-show-student/' . $bookingId . '/' . $studentId;

            $bookACallResponse = Http::post($bookACallApiEndPoint, $payload);

            if (!$bookACallResponse->successful()) {
                Log::error('Failed to fetch bookings: ' . $bookACallResponse->body());
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data Added Successfully'
                ], 500);
            }

            if ($bookACallResponse->json()) {
                return $bookACallResponse->json();
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to submit data in no show'
            ], 500);
        }
    }

    /**
     * Function For NoShow Delete
     * @param \Illuminate\Http\Request $request
     * @param mixed $bookingId
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function noShowStudentDelete(Request $request, $bookingId)
    {
        try {
            $studentId = Auth::user()->id;

            // Construct the API endpoint
            $bookACallApiEndPoint = env('BOOK_A_CALL_API') . 'no-show-student-delete/' . $bookingId;

            // Send the delete request to the external API
            $bookACallResponse = Http::delete($bookACallApiEndPoint, $request->all());

            // Check if the response is not successful
            if (!$bookACallResponse->successful()) {
                Log::error('Failed to delete no-show record for student ID: ' . $studentId . ', Booking ID: ' . $bookingId . '. Response: ' . $bookACallResponse->body());
                return response()->json([
                    'status' => 'error',
                    'data' => [],
                    'message' => 'Failed to delete no-show record.'
                ], 500);
            }

            // Return the JSON response if present
            if ($bookACallResponse->json()) {
                return response()->json([
                    'status' => 'success',
                    'data' => $bookACallResponse->json(),
                    'message' => 'No-show record deleted successfully.'
                ], 200);
            } else {
                // Handle case where response is empty
                return response()->json([
                    'status' => 'error',
                    'data' => [],
                    'message' => 'No response received from the API.'
                ], 500);
            }
        } catch (\Exception $e) {
            // Log any exceptions and return a generic error message
            Log::error('Exception in noShowStudentDelete: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while deleting the no-show record.'
            ], 500);
        }
    }
}

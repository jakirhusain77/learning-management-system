<?php

namespace Modules\StudentBookACall\Http\Traits;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Helpers\TimezoneHelper;
use Modules\StudentBookACall\Transformers\StudentMeetingResource;

trait StudentMeetingTrait
{

    public function studentMeetings(Request $request)
    {
        $studentId = Auth::user()->id;

        $request->merge(['studentId' => $studentId]);

        if (!$request->has('meeting_status')) {
            $request->merge(['meeting_status' => "upcoming_calls"]);
        }

        $bookACallApiEndPoint = env('BOOK_A_CALL_API') . 'student/meetings/' . $studentId;
        $bookACallResponse = Http::get($bookACallApiEndPoint);

        if (!$bookACallResponse->successful()) {
            Log::error('Failed to update booking in BookACall API: ' . $bookACallResponse->body());
            return response()->json([
                'message' => 'This slots is not available for booking, please try for another time slot.',
                'status' => 'success'
            ], $bookACallResponse->status());
        }

        if (isset($bookACallResponse->json('data')['meeting_id'])) {
            return response()->json([
                'status' => $bookACallResponse->json('status'),
                'data' => $bookACallResponse->json('data'),
                'message' => $bookACallResponse->json('message')
            ]);
        } else {
            return response()->json([
                'status' => 'error',
                'data' => [],
                'message' => 'Failed to fetch calls.'
            ]);
        }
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
                    '&endDate=' . $request->endDate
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
                    '&timeZone=' .  $request->timeZone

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

            $meeting = BookACallMeeting::where('student_id', $studentId)->where('meeting_id', $request->meeting_id)->update([
                'student_comment' => $request->review
            ]);

            if ($meeting) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Feedback Submitted Successfully'
                ], 200);
            } else {
                throw new \Exception('Failed to add review', 500);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], $e->getCode());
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
}

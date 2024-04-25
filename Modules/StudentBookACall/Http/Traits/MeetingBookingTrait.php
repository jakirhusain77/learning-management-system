<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallMeetingBooking;
use Modules\StudentBookACall\Entities\BookACallUserEvent;
use Modules\StudentBookACall\Jobs\MeetingsCsvExportJob;
use Modules\StudentBookACall\Transformers\MeetingResouce;

trait MeetingBookingTrait
{
    public function createBooking(Request $request, $userId)
    {
        try {
            $apiKey = env('API_KEY');
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

            $getUser = BookACallUserEvent::where('user_id', $userId)
                ->where('event_id', $request->eventTypeId)->first();

            $requestData = $request->all();

            $requestData = array_merge($requestData, ['metadata' => (object) []]);

            $response = Http::withHeaders([
                // Add any custom headers if required
            ])->post($meetingApiBaseUrl . 'bookings?apiKey=' . $apiKey, $requestData);

            if ($response->successful()) {
                // Request was successful
                $responseData = $response->json();
                // \Log::info($responseData);
                // return $responseData;
                // Check if required properties exist before accessing them
                // $meetingUserId = isset($responseData->uid) ? $responseData->uid : null;
                if ($response->successful()) {
                    // Parse the response JSON
                    $responseData = $response->json();

                    // Create a new BookACallMeetingBooking record
                    BookACallMeetingBooking::create([
                        'user_id' => $userId,
                        'meeting_user_id' => $responseData['uid'],
                        'title' => $responseData['title'],
                        'description' => $responseData['description'],
                        'start_time' => $responseData['startTime'],
                        'end_time' => $responseData['endTime'],
                        'event_id' => $responseData['eventTypeId'],
                        'location' => $responseData['location'],
                        'metadata' => $responseData['metadata'],
                    ]);
                    return response()->json(['message' => 'Booking has been created'], 201);
                }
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

    public function myMeetings(Request $request, int $userId)
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return MeetingResouce::collection(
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
                    'bookMeetings' => function ($query) use ($userId) {
                        $query->where('user_id', $userId);
                    }
                ]),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }


    public function export(): JsonResponse
    {
        $request = request();

        MeetingsCsvExportJob::dispatch(
            $request?->user(),
            $request?->all()
        );

        return apiResponse('', 'Mettings Csv file exporting started');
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
}

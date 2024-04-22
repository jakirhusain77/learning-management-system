<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallUserEvent;
use Modules\StudentBookACall\Jobs\MeetingsCsvExportJob;
use Modules\StudentBookACall\Transformers\MeetingResouce;

trait MeetingBookingTrait
{
    public function createBooking(Request $request)
    {
        try {
            $apiKey = env('API_KEY');
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

            // Define the POST body
            $postData = [
                "eventTypeId" => 2323232,
                "start" => "2023-05-24T13:00:00.000Z",
                "end" => "2023-05-24T13:30:00.000Z",
                "responses" => [
                    [
                        "name" => "Rajdeep Rangra",
                        "email" => "hello@gmail.com",
                        "metadata" => [],
                        "location" => "Calcom HQ"
                    ]
                ],
                "timeZone" => "Europe/London",
                "language" => "en",
                "title" => "Debugging between Syed Ali Shahbaz and Hello Hello",
                "description" => null,
                "status" => "PENDING",
                "smsReminderNumber" => null
            ];

            $response = Http::withHeaders([
                // Add any custom headers if required
            ])->post($meetingApiBaseUrl . 'bookings?apiKey=' . $apiKey, $postData);

            // Log request headers if available
            if ($response->collect()->has('request')) {
                \Log::info('Request Headers: ' . json_encode($response->collect()['request']->headers()));
            } else {
                \Log::info('Request Headers: N/A');
            }

            if ($response->successful()) {
                // Request was successful
                $responseData = $response->json();
                // Check if 'event_type' key exists in the response
                if (isset($responseData['event_type'])) {
                    // $eventTypeData = $responseData['event_type'];
                    // InsertBookACallUserEventJob::dispatch($eventTypeData, $request->user_id);
                    return $responseData;
                } else {
                    // 'event_type' key not found in the response
                    \Log::error('Error: Missing "event_type" key in the response.');
                    return response()->json(['error' => 'Unexpected response from the server'], 500);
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
                    'meetings' => function ($query) use ($userId) {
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

        return apiResponse('', 'Performance Coach Csv file exporting started');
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

<?php

namespace Modules\StudentBookACall\Http\Traits;


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Entities\BookACallUserEvent;
use Modules\StudentBookACall\Jobs\InsertBookACallUserEventJob;
use Modules\StudentBookACall\Transformers\SpecificUserEventResource;

trait EventsTrait
{
    public function createInstructorEvent(Request $request)
    {
        try {
            $apiKey = env('API_KEY');

            // Initialize an empty array for booking fields
            $bookingFields = [];

            // Check if booking fields are provided in the request
            if ($request->has('bookingFields')) {
                // Iterate through each booking field provided in the request
                foreach ($request->bookingFields as $field) {
                    // Validate booking field type
                    $validFieldTypes = ['name', 'text', 'textarea', 'number', 'email', 'phone', 'address', 'multiemail', 'select', 'multiselect', 'checkbox', 'radio', 'radioInput', 'boolean'];
                    if (!isset($field['type']) || !in_array($field['type'], $validFieldTypes)) {
                        return response()->json(['error' => 'Invalid booking field type: ' . ($field['type'] ?? 'null')], 400);
                    }

                    // Create a new booking field array
                    $bookingField = [
                        "name" => $field['name'] ?? null,
                        "type" => $field['type'] ?? null,
                        "label" => $field['label'] ?? null,
                        "placeholder" => $field['placeholder'] ?? null,
                        "required" => $field['required'] ?? false,
                        "editable" => $field['editable'] ?? null,
                        "sources" => [
                            [
                                "id" => "user",
                                "type" => "user",
                                "label" => "User",
                                "fieldRequired" => true
                            ]
                        ]
                    ];

                    // Add the booking field to the bookingFields array
                    $bookingFields[] = $bookingField;
                }
            }

            // Make the POST request with the dynamically created booking fields
            $response = Http::post(
                env('MEETING_API_BASE_URL') . 'event-types?apiKey=' . $apiKey,
                [
                    "title" => $request->event_title,
                    "slug" => Str::slug($request->event_title),
                    "userId" => $request->meeting_id,
                    "length" => $request->event_length,
                    "metadata" => $request->metadata,
                    "bookingFields" => $bookingFields
                ]
            );

            if ($response->successful()) {
                // Request was successful
                $responseData = $response->json();
                $eventTypeData = $responseData['event_type'];

                InsertBookACallUserEventJob::dispatch($eventTypeData, $request->user_id);
                return $responseData;
            } else {
                // Request failed
                $errorCode = $response->status();
                $errorBody = $response->body();
                \Log::error('Error occurred while creating event. Response body: ' . $errorBody);
                return response()->json(['error' => 'Something went wrong'], $errorCode);
            }
        } catch (\Exception $e) {
            // Log any exceptions that occur
            \Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }

    /**
     * Funtion Will Return All the Events of Specific User
     */
    public function getSpecificUserEvent($userId)
    {
        $userEvents = BookACallUserEvent::where('user_id', $userId)->get();
        $meta = [
            'total_events' => $userEvents->count(),
        ];
        return SpecificUserEventResource::collection($userEvents)->additional([
            'meta' => $meta
        ]);
    }

    public function editEventType($request, $eventId)
    {
        $eventData = BookACallUserEvent::where('event_id', $eventId)->first();

        if (!$eventData) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        $url = env('MEETING_API_BASE_URL') . 'event-types/' . $eventId . '?apiKey=' . env('API_KEY');

        $payload = [
            'title' => $request->event_title,
            'slug' => Str::slug($request->event_title)
        ];

        try {
            $response = Http::patch($url, $payload);

            if ($response->successful()) {
                $eventData->update([
                    'event_title' => $request->event_title,
                    'event_slug' => Str::slug($request->event_title)
                ]);

                return response()->json([
                    'eventData' => $eventData->fresh(),
                    'message' => 'Event updated successfully'
                ], 200);
            } else {
                return response()->json([
                    'message' => 'Failed to update event in the third-party API',
                    'status' => $response->status(),
                    'response' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while updating event',
                'status' => 500,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function removeSpecificEvent($eventId)
    {
        try {
            $url = env('MEETING_API_BASE_URL') . 'event-types/' . $eventId . '?apiKey=' . env('API_KEY');
            $response = Http::delete($url);
            if ($response->successful()) {
                // Delete the corresponding rows from BookACallUserEvent
                BookACallUserEvent::where('event_id', $eventId)->delete();
                // Get all meetings with the given event ID
                $meetings = BookACallMeeting::where('event_id', $eventId)->get();
                if (!$meetings->isEmpty()) {
                    foreach ($meetings as $meeting) {
                        $meetingId = $meeting->meeting_id;
                        BookACallMeeting::where('event_id', $eventId)->delete();
                        try {
                            $meetingUrl = env('MEETING_API_BASE_URL') . 'bookings/' . $meetingId . '/cancel?apiKey=' . env('API_KEY');
                            $meetingResponse = Http::delete($meetingUrl);
                            if ($meetingResponse->successful()) {
                                return response()->json([
                                    'data' => [],
                                    'status' => 'success',
                                    'message' => 'Event deleted successfully and its related meeting are cancelled.'
                                ], 200);
                            } else {
                                return response()->json([
                                    'data' => [],
                                    'status' => 'error',
                                    'message' => 'Failed to delete event or cancel its related meetings.'
                                ], $meetingResponse->status());
                            }
                        } catch (\Exception $e) {
                            return 'An error occurred while cancelling a meeting.';
                        }
                    }
                }
                return response()->json([
                    'data' => [],
                    'status' => 'success',
                    'message' => 'Event deleted successfully and its related meeting are cancelled.'
                ], 200);
            } else {
                return response()->json([
                    'data' => [],
                    'status' => 'error',
                    'message' => 'Failed to remove the event.'
                ], 500);
            }
        } catch (\Exception $e) {
            return 'An error occurred while processing the request.';
        }
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->eventRepository->allWithSearchWithOutPaginationCount();
        $from = 1;
        $to = min($totalRecordsCount, $rows);

        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }

            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->eventRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                $from = $totalBeforeCursor + 1;
                $to = min($totalRecordsCount, $rows + $totalBeforeCursor);
            } else {
                $totalAfterCursor = $this->eventRepository->allWithSearchCountWithPreviousPageCursor(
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

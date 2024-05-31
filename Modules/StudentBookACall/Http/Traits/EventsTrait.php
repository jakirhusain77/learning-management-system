<?php

namespace Modules\StudentBookACall\Http\Traits;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\StudentBookACall\Entities\BookACallUserEvent;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Jobs\InsertBookACallUserEventJob;
use Modules\StudentBookACall\Transformers\SpecificUserEventResource;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use Modules\StudentBookACall\Entities\Team;
use Modules\StudentBookACall\Helpers\TimezoneHelper;

trait EventsTrait
{
    public function createInstructorEvent($request, $userId)
    {
        try {
            $apiKey = env('API_KEY');
            $meetingApiBaseUrl = env('MEETING_API_BASE_URL');
            $meetingId = User::where('id', $userId)->pluck('meeting_id')->first();
            $slug = Str::slug($request->title);

            // Convert metadata to an object if it's an array
            $metadata = $request->metadata ?? [];
            $metadata = (object) $metadata;

            // Add meetingId to the request data
            $requestData = $request->except('metadata');
            $requestData['metadata'] = $metadata;
            $requestData['userId'] = $meetingId;
            $requestData['slug'] = $slug;
            $requestData['bookingFields'] = $request->bookingFields;

            $timezone = TimezoneHelper::getUserTimezone($userId);
            // Default fields need to be add
            $requestData['hidden'] = false;
            $requestData['eventName'] = $request->title;
            $requestData['scheduleId'] = $request->schedule_id;
            $requestData['timeZone'] = $timezone;
            $requestData['periodType'] = "UNLIMITED";
            $requestData['periodStartDate'] = null;
            $requestData['periodEndDate'] = null;
            $requestData['periodDays'] = null;
            $requestData['periodCountCalendarDays'] = null;
            $requestData['requiresConfirmation'] = false;
            $requestData['disableGuests'] = false;
            $requestData['hideCalendarNotes'] = false;
            $requestData['minimumBookingNotice'] = 120;
            $requestData['beforeEventBuffer'] = 0;
            $requestData['afterEventBuffer'] = 0;
            $requestData['schedulingType'] = null;
            $requestData['price'] = 0;
            $requestData['currency'] = "usd";
            $requestData['slotInterval'] = null;
            $requestData['successRedirectUrl'] = null;
            $requestData['description'] = $request->description;
            $requestData['locations'] = [
                [
                    "type" => "integrations:google:meet"
                ]
            ];


            // Make the POST request with the dynamically created booking fields
            $response = Http::post(
                $meetingApiBaseUrl . 'event-types?apiKey=' . $apiKey,
                $requestData
            );

            if ($response->successful()) {
                // Request was successful
                $responseData = $response->json();
                $eventTypeData = $responseData['event_type'];
                $scheduleId = $request->schedule_id;
                $eventTypeData = array_merge($eventTypeData, ['schedule_id' => $scheduleId]);

                // Dispatch job to insert user event
                InsertBookACallUserEventJob::dispatch($eventTypeData, $userId);


                return $responseData;
            } else {
                // Request failed
                $errorCode = $response->status();
                $errorBody = $response->body();
                Log::error('Error occurred while creating event. Response body: ' . $errorBody);
                return response()->json(['error' => 'Something went wrong'], $errorCode);
            }
        } catch (\Exception $e) {
            // Log any exceptions that occur
            Log::error('Exception occurred: ' . $e->getMessage());
            return response()->json(['error' => 'Something went wrong'], 500);
        }
    }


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
            'title' => $request->title,
            'description' => $request->description,
            'slug' => Str::slug($request->title),
            "bookingFields" => $request->bookingFields,
            'scheduleId' => $request->schedule_id
        ];
        try {
            $response = Http::patch($url, $payload);
            if ($response->successful()) {
                $eventData->update([
                    'event_title' => $request->title,
                    'description' => $request->description,
                    'event_slug' => Str::slug($request->title),
                    'schedule_id' => $request->schedule_id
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
        $teamEventId = Team::where('event_id', $eventId)->first();
        if ($teamEventId) {
            return response()->json([
                'data' => [],
                'status' => 'Fail',
                'message' => 'Cannot Delete the Event Because It is Related to the team'
            ], 500);
        }

        try {
            $url = env('MEETING_API_BASE_URL') . 'event-types/' . $eventId . '?apiKey=' . env('API_KEY');
            $response = Http::delete($url);

            if ($response->successful()) {
                // Update event status in BookACallUserEvent table
                BookACallUserEvent::where('event_id', $eventId)->update(['event_status' => BookACallUserEvent::CANCELLED_EVENT]);

                // Get all meetings with the given event ID
                $meetings = BookACallMeeting::where('event_id', $eventId)->get();

                if (!$meetings->isEmpty()) {
                    foreach ($meetings as $meeting) {
                        $meetingId = $meeting->meeting_id;

                        // Update event status in BookACallMeeting table
                        BookACallMeeting::where('event_id', $eventId)->update(['event_status' => BookACallMeeting::DELETED_EVENT]);

                        try {
                            // Cancel meeting via API
                            $meetingUrl = env('MEETING_API_BASE_URL') . 'bookings/' . $meetingId . '/cancel?apiKey=' . env('API_KEY');
                            $meetingResponse = Http::delete($meetingUrl);

                            if ($meetingResponse->successful()) {
                                return response()->json([
                                    'data' => [],
                                    'status' => 'success',
                                    'message' => 'Event deleted successfully and its related meetings are also Deleted.'
                                ], 200);
                            } else {
                                return response()->json([
                                    'data' => [],
                                    'status' => 'error',
                                    'message' => 'Failed to cancel meetings related to the event.'
                                ], $meetingResponse->status());
                            }
                        } catch (\Exception $e) {
                            return response()->json([
                                'data' => [],
                                'status' => 'error',
                                'message' => 'An error occurred while cancelling a meeting.'
                            ], 500);
                        }
                    }
                }

                return response()->json([
                    'data' => [],
                    'status' => 'success',
                    'message' => 'Event deleted successfully.'
                ], 200);
            } else {
                return response()->json([
                    'data' => [],
                    'status' => 'error',
                    'message' => 'Failed to remove the event.'
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'data' => [],
                'status' => 'error',
                'message' => 'An error occurred while processing the request.'
            ], 500);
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

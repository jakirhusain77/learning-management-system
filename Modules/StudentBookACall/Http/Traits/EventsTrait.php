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
use Exception;
use Modules\StudentBookACall\Entities\Team;
use Modules\StudentBookACall\Helpers\TimezoneHelper;

trait EventsTrait
{
    public function createInstructorEvent($request)
    {
       try {

          $payload = $request->all();

            // Get the base URL from .env file
            $baseApiUrl = env('MEETING_API_BASE_URL');

            // Append the endpoint to the base URL for update
            $apiEndpoint = $baseApiUrl . 'event-types';

            // Send the PUT request (assuming the endpoint supports PUT for updates)
            $response = Http::post($apiEndpoint, $payload);
            // Define the payload based on the request input
            $payload = $request->all();

            $response = Http::post($apiEndpoint, $payload);

            if ($response->successful()) {
                // Return success response
                return response()->json([
                    'status' => 'success',
                    'message' => 'Event created successfully',
                    'data' => $response->json()
                ], 200);
            } else {
                // Handle API error response
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to create event',
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Error occurred while creating event', ['message' => $e->getMessage()]);
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create event',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    // public function getSpecificUserEvent($userId)
    // {
    //     // dd($userId);
    //     $userEvents = BookACallUserEvent::where('user_id', $userId)->get();
    //     $meta = [
    //         'total_events' => $userEvents->count(),
    //     ];
    //     return SpecificUserEventResource::collection($userEvents)->additional([
    //         'meta' => $meta
    //     ]);
    // }


    // public function editEventType( $request, $eventId)
    // {

    //     try {
    //         $response = Http::patch($url, $payload);

    //         if ($response->successful()) {
    //             $eventData->update([
    //                 'event_title' => $request->input('title'),
    //                 'description' => $request->input('description'),
    //                 'event_slug' => Str::slug($request->input('title')),
    //                 'schedule_id' => $request->input('schedule_id')
    //             ]);

    //             return response()->json([
    //                 'eventData' => $eventData->fresh(),
    //                 'message' => 'Event updated successfully'
    //             ], 200);
    //         } else {
    //             return response()->json([
    //                 'message' => 'Failed to update event in the third-party API',
    //                 'status' => $response->status(),
    //                 'response' => $response->body()
    //             ], $response->status());
    //         }
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'message' => 'An error occurred while updating event',
    //             'status' => 500,
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }

    public function editEventType($request, $eventId)
    {
        try {
            $payload = $request->all();

            $response = Http::put(env('MEETING_API_BASE_URL') . "event-types/{$eventId}", $payload);

            if ($response->successful()) {

               return response()->json([
                    'eventData' => $response->json(), // Assuming the API returns the updated event data
                    'message' => 'Event updated successfully'
                ], 200);

            } else {
                return response()->json([
                    'message' => 'Failed to update event in the third-party API',
                    'status' => $response->status(),
                    'response' => $response->body()
                ], $response->status());
            }

        } catch (Exception $e) {
            return response()->json([
                'message' => 'An error occurred while updating the event',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    //  public function removeSpecificEvent($eventId)
    // {
    //     $teamEventId = Team::where('event_id', $eventId)->first();
    //     if ($teamEventId) {
    //         return response()->json([
    //             'data' => [],
    //             'status' => 'Fail',
    //             'message' => 'Cannot Delete the Event Because It is Related to the team'
    //         ], 500);
    //     }

    //     try {
    //         $url = env('MEETING_API_BASE_URL') . 'event-types/' . $eventId . '?apiKey=' . env('API_KEY');
    //         $response = Http::delete($url);

    //         if ($response->successful()) {
    //             // Update event status in BookACallUserEvent table
    //             BookACallUserEvent::where('event_id', $eventId)->update(['event_status' => BookACallUserEvent::CANCELLED_EVENT]);

    //             // Update all meetings with the given event ID
    //             BookACallMeeting::where('event_id', $eventId)->update(['event_status' => BookACallMeeting::DELETED_EVENT]);

    //             return response()->json([
    //                 'data' => [],
    //                 'status' => 'success',
    //                 'message' => 'Event deleted successfully.'
    //             ], 200);
    //         } else {
    //             return response()->json([
    //                 'data' => [],
    //                 'status' => 'error',
    //                 'message' => 'Failed to remove the event.'
    //             ], 500);
    //         }
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'data' => [],
    //             'status' => 'error',
    //             'message' => 'An error occurred while processing the request.'
    //         ], 500);
    //     }
    // }


    public function removeSpecificEvent($eventId)
    {

        try {
                // Get the base URL from .env file or configuration
                $baseApiUrl = env('MEETING_API_BASE_URL');
                    $baseApiUrl = env('MEETING_API_BASE_URL');

                // Build the full API endpoint URL with query parameters\

                  $apiEndpoint = $baseApiUrl . 'event-types/'.$eventId;

                \Log::info("Deleting URL: " . $apiEndpoint);

                // Send the DELETE request
                $response = Http::delete($apiEndpoint);

                // Handle the response
                if ($response->successful()) {
                     return response()->json([
                    'data' => [],
                    'status' => 'success',
                    'message' => 'Event deleted successfully.'
                ], 200);
                } else {
                    \Log::error("Failed to delete data: " . $response->body());
                     return response()->json([
                    'data' => [],
                    'status' => 'error',
                    'message' => 'Failed to remove the event.'
                ], 500);
                }
            } catch (\Exception $e) {
                \Log::error("Error deleting Event: " . $e->getMessage());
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

<?php

namespace Modules\StudentBookACall\Http\Controllers;

use App\Models\User;
use AWS\CRT\Log;
use Exception;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Http\Traits\EventsTrait;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Repositories\Classes\EventRepository;


class EventController extends Controller
{
    use EventsTrait;
    protected $eventRepository;

    public function __construct(EventRepository $eventRepository)
    {
        $this->eventRepository = $eventRepository;
    }
    /**
     * Display a listing of the resource
     * @return Renderable
     */

    public function index(Request $request, $userId)
    {
        try {
            // Retrieve the meeting_id from the User model based on the provided id
            $meetingId = User::where('id', $userId)->value('meeting_id');

            // Check if meeting_id is retrieved correctly
            if (!$meetingId) {
                return response()->json([
                    'message' => 'User meeting ID not found'
                ], 404);
            }

            // Make a request to the third-party API
            $baseApiUrl = env('MEETING_API_BASE_URL');
            $apiEndpoint = $baseApiUrl . 'event-types/' . $meetingId;

            $response = Http::get($apiEndpoint);

            if ($response->successful()) {
                // Parse events from the API response
                $events = $response->json()['data']; // Adjust based on API response structure

                // Initialize pagination details
                $pagination = [
                    'links' => [
                        'first' => null,
                        'last' => null,
                        'prev' => null,
                        'next' => null
                    ],
                    'meta' => [
                        'path' => url()->current(),
                        'per_page' => 15,
                        'total_events' => count($events),
                        'range' => [
                            'from' => 1,
                            'to' => count($events),
                            'total' => count($events)
                        ]
                    ]
                ];

                // Return events and pagination details as JSON response
                return response()->json([
                    'data' => $events,
                    'links' => $pagination['links'],
                    'meta' => $pagination['meta'],
                    'message' => "Events Fetched Successfully"
                ], 200);
            } else {
                // Handle API error response
                return response()->json([
                    'message' => 'Failed to fetch events.',
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Error occurred while fetching events', ['message' => $e->getMessage()]);
            return response()->json([
                'message' => 'Failed to fetch events.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function adminIndex(Request $request, $userId)
    {
        try {
            // Retrieve the meeting_id from the User model based on the provided id
            $meetingId = User::where('id', $userId)->value('meeting_id');

            // Check if meeting_id is retrieved correctly
            if (!$meetingId) {
                return response()->json([
                    'message' => 'User meeting ID not found'
                ], 404);
            }

            // Make a request to the third-party API
            $baseApiUrl = env('MEETING_API_BASE_URL');
            $apiEndpoint = $baseApiUrl . 'admin-event-view/' . $meetingId;

            $response = Http::get($apiEndpoint);

            if ($response->successful()) {
                // Parse events from the API response
                $events = $response->json()['data']; // Adjust based on API response structure

                // Initialize pagination details
                $pagination = [
                    'links' => [
                        'first' => null,
                        'last' => null,
                        'prev' => null,
                        'next' => null
                    ],
                    'meta' => [
                        'path' => url()->current(),
                        'per_page' => 15,
                        'total_events' => count($events),
                        'range' => [
                            'from' => 1,
                            'to' => count($events),
                            'total' => count($events)
                        ]
                    ]
                ];

                // Return events and pagination details as JSON response
                return response()->json([
                    'data' => $events,
                    'links' => $pagination['links'],
                    'meta' => $pagination['meta'],
                    'message' => "Events Fetched Successfully"
                ], 200);
            } else {
                // Handle API error response
                return response()->json([
                    'message' => 'Failed to fetch events.',
                    'error' => $response->body()
                ], $response->status());
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Error occurred while fetching events', ['message' => $e->getMessage()]);
            return response()->json([
                'message' => 'Failed to fetch events.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */

    public function createEvent(Request $request)
    {
        return $this->createInstructorEvent($request);
    }


    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */


    public function editEvent(Request $request, $eventId)
    {
        $response = $this->editEventType($request, $eventId);

        return $response;
    }

    public function deleteEvent($eventId)
    {
        return  $this->removeSpecificEvent($eventId);
    }

    public function getTimeZone()
    {
             try {
            // Make a request to the third-party API

            $baseApiUrl = env('MEETING_API_BASE_URL');
            $apiEndpoint = $baseApiUrl . 'time-zone';

            $response = Http::get($apiEndpoint);
        if ($response->successful()) {
                // Parse events from the API response
                $events = $response->json()['data']; // Adjust based on API response structure
                // Initialize pagination as an empty array initially
                $pagination = [];

                // Check if pagination data exists in the API response
                if (isset($response->json()['pagination'])) {
                    $pagination = $response->json()['pagination'];
                }

                // Return events and pagination details as JSON response
                return response()->json([
                    'status' => 'success',
                    'data' => $events,
                    'pagination' => $pagination,
                    'message' => "Events fetched successfully"
                ], 200);
            } else {
                // Handle API error response
                return response()->json(['status' => 'error', 'message' => 'Failed to fetch events.', 'error' => $response->body()], $response->status());
            }
        } catch (\Exception $e) {
            // Handle exceptions
            \Log::error('Error occurred while fetching events', ['message' => $e->getMessage()]);
            return response()->json(['status' => 'error', 'message' => 'Failed to fetch events.', 'error' => $e->getMessage()], 500);
        }

    }

    public function updateHasEvent(Request $request)
    {
        try{
            User::where('meeting_id', $request->userId)->update([
                'has_event' => $request->has_event
            ]);

            return response()->json([
                'status' => 'success',
                'data' => [],
                'message' => 'Updated successfully'
            ]);
        } catch(Exception $e) {
            \Log::error($e->getMessage());
            return response()->json([
                'status' => 'error',
                'data' => [],
                'message' => 'Failed to Update'
            ]);
        }

    }

}

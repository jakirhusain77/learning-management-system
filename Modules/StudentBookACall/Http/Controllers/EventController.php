<?php

namespace Modules\StudentBookACall\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Http\Traits\EventsTrait;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Repositories\Classes\EventRepository;
use Modules\StudentBookACall\Repositories\Classes\GetUserRepository;
use Modules\StudentBookACall\Transformers\EventResource;
use Modules\StudentBookACall\Repositories\Interfaces\EventRepositoryInterface;
use Modules\StudentBookACall\Repositories\Interfaces\GetUserRepositoryInterface;
use Modules\StudentBookACall\Transformers\GetEventUserResource;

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
        $rows = 15;
        if ($request->has('rows')) {
            $rows = (int) $request->input('rows');
        }
        $request->merge(['userId' => $userId]);
        // Fetch events from the repository
        $events = $this->eventRepository->allWithSearch(
            ['*'],
            ['meetings', 'availability' => fn ($query) => $query->select([
                    'schedule_id',
                    'schedule_title'
                ]),
                'meetings' => fn ($query) => $query
                        ->with([
                            'team' => fn ($query) => $query->select([
                                'id',
                                'title'
                            ])
                        ])
            ],
            $rows
        );
        $apiKey = env('API_KEY');
        $meetingApiBaseUrl = env('MEETING_API_BASE_URL');
        // Iterate through each event and fetch additional data from the third-party API
        foreach ($events as $event) {
            // Make the third-party API call
            $response = Http::get($meetingApiBaseUrl . 'event-types/' . $event->event_id, [
                'apiKey' => $apiKey
            ]);
            // Check if the API call was successful
            if ($response->successful()) {
                // Process the response data
                $thirdPartyData = $response->json();
                $event->thirdPartyData = $thirdPartyData;
            }
        }
        // Return the event resources
        return EventResource::collection($events)->additional([
            'meta' => [
                'totalEvents' => $this->eventRepository->totalEvents(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }


    public function getEventUser(Request $request, $eventId)
    {
        $apiKey = env('API_KEY');
        $meetingApiBaseUrl = env('MEETING_API_BASE_URL');
        $response = Http::get($meetingApiBaseUrl . 'event-types/' . $eventId, [
            'apiKey' => $apiKey
        ]);

        // Check if the API call was successful
        if ($response->successful()) {
            $meeting_id = $response->json('event_type')['userId'];

            $user = User::where('meeting_id', $meeting_id)->first();

            if ($user) {
                return response()->json([
                    'status' => 'success',
                    'data' => new GetEventUserResource($user)
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User not found'
                ], 404);
            }
        } else {
            // Handle API call failure
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve third-party data',
                'error' => $response->body()
            ], $response->status());
        }
    }


    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */

    public function createEvent(Request $request, $userId)
    {
        return $this->createInstructorEvent($request, $userId);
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
}

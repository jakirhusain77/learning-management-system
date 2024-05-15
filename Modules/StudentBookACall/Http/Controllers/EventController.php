<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Http\Traits\EventsTrait;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Transformers\EventResource;
use Modules\StudentBookACall\Repositories\Interfaces\EventRepositoryInterface;

class EventController extends Controller
{
    use EventsTrait;

    public function __construct(
        protected EventRepositoryInterface $eventRepository,
    ) {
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
            ['user'],
            $rows
        );

        $apiKey = env('API_KEY');
        $meetingApiBaseUrl = env('MEETING_API_BASE_URL');

        // Iterate through each event and fetch additional data from the third-party API
        foreach ($events as $event) {
            // Check if the event status is "cancelled"
            if ($event->status !== 'cancelled') {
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
        }

        // Return the event resources
        return EventResource::collection($events)->additional([
            'meta' => [
                'totalEvents' => $this->eventRepository->totalEvents(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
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
     * Show the specified resource.
     * @param int $userId
     * @return AnonymousResourceCollection
     */
    public function getUserEvent(Request $request, $userId)
    {
        return $this->getSpecificUserEvent($request, $userId);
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

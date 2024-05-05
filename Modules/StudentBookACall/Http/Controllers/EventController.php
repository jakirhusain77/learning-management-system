<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Http\Traits\EventsTrait;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\StudentBookACall\Transformers\EventResource;
use Modules\StudentBookACall\Repositories\Classes\EventRepository;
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
    public function index(Request $request, $userId): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $request->merge(['userId' => $userId]);

        return EventResource::collection(
            $this->eventRepository->allWithSearch(
                ['*'],
                ['user'],
                $rows
            )
        )->additional([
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

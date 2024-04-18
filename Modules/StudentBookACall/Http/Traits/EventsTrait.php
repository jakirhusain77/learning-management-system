<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\StudentBookACall\Entities\BookACallUserEvent;
use Modules\StudentBookACall\Jobs\InsertBookACallUserEventJob;
use Modules\StudentBookACall\Transformers\SpecificUserEventResource;

trait EventsTrait
{
    public function createInstructorEvent(Request $request)
    {
        try {
            $apiKey = env('API_KEY');
            $response = Http::post(
                env('MEETING_API_BASE_URL') . 'event-types?apiKey=' . $apiKey,
                [
                    "title" => $request->event_title,
                    "slug" => Str::slug($request->event_title),
                    "userId" => $request->meeting_id,
                    "length" => $request->event_length,
                    "metdata" => $request->metadata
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
}

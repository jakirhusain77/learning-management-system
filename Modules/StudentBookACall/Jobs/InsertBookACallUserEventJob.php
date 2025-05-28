<?php

namespace Modules\StudentBookACall\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Entities\BookACallUserEvent;

class InsertBookACallUserEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    protected $eventTypeData;
    protected $userId;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($eventTypeData, $userId)
    {
        $this->eventTypeData = $eventTypeData;
        $this->userId = $userId;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            $eventData = $this->retrieveEventData($this->eventTypeData['id']);

            if ($eventData && isset($eventData['event_type']['link'])) {
                $this->createBookACallUserEvent($eventData);
             //   \Log::info("BookACallUserEvent created successfully.");
            }
        } catch (\Exception $e) {
            \Log::error("Error occurred while handling the job: " . $e->getMessage());
        }
    }

    private function retrieveEventData($eventId)
    {
        $eventData = json_decode($this->checkUserInThirdPartyApi($eventId), true);
        return $eventData ?: [];
    }

    private function createBookACallUserEvent($eventData)
    {
        $bookACallUserEvent = new BookACallUserEvent();
        $bookACallUserEvent->fill([
            'event_id' => $this->eventTypeData['id'],
            'event_title' => $this->eventTypeData['title'],
            'event_slug' => $this->eventTypeData['slug'],
            'event_link' => $eventData['event_type']['link'],
            'event_length' => $eventData['event_type']['length'],
            'user_id' => $this->userId,
            'schedule_id' => $this->eventTypeData['schedule_id'],
            'description' => $eventData['event_type']['description'],
        ]);
        $bookACallUserEvent->save();
    }


    private function checkUserInThirdPartyApi($id)
    {
        // Retrieve the API key from the .env file
        $apiKey = env('API_KEY');

        // Send a request to the third-party API to check if the user exists
        return Http::get("meeting-api.lawsikho.in/v1/event-types/{$id}?apiKey={$apiKey}")
            ->throw(); // Throw an exception for non-2xx responses
    }
}

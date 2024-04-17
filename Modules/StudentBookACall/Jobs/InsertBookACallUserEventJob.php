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
        $eventTypeData = $this->eventTypeData;
        $userId = $this->userId;

        try {
            // Retrieve event data from the third-party API
            $eventData1 = $this->checkUserInThirdPartyApi($eventTypeData['id']);
            $eventData = json_decode($eventData1, true);

            // Check if the 'event_type' key exists in the event data
            if (isset($eventData['event_type'])) {
                // Access the link attribute if it exists
                $link = $eventData['event_type']['link'] ?? null;

                $bookACallUserEvent = new BookACallUserEvent();
                $bookACallUserEvent->event_id = $eventTypeData['id'];
                $bookACallUserEvent->event_title = $eventTypeData['title'];
                $bookACallUserEvent->event_slug = $eventTypeData['slug'];
                $bookACallUserEvent->event_link = $link;
                $bookACallUserEvent->user_id = $userId;

                $bookACallUserEvent->save();
                \Log::info("BookACallUserEvent created successfully.");
            } else {
                \Log::error("Failed to retrieve event data from the third-party API.");
            }
        } catch (\Exception $e) {
            \Log::error("Error occurred while handling the job: " . $e->getMessage());
        }
    }

    private function checkUserInThirdPartyApi($id)
    {
        // Send a request to the third-party API to check if the user exists
        return Http::get('meeting-api.lawsikho.in/v1/event-types/' . $id . '?apiKey=cal_fcc47d1f373027ea874b7abdff1d1bc1')
            ->throw(); // Throw an exception for non-2xx responses
    }
}

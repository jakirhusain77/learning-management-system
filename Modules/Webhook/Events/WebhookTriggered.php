<?php

namespace Modules\Webhook\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WebhookTriggered
{
    use SerializesModels , Dispatchable;
    

    public string $eventName;
    public mixed $payload;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(string $eventName, mixed $payload)
    {
        \Log::info('WebhookTriggered event is dispatched', ['event' => $eventName, 'payload' => $payload]);
        $this->eventName = $eventName;
        $this->payload = $payload;
    }

    /**
     * Get the channels the event should be broadcast on.
     *
     * @return array
     */
    // public function broadcastOn()
    // {
    //     return [];
    // }
}

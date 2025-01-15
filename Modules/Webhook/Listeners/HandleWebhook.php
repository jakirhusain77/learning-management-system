<?php

namespace Modules\Webhook\Listeners;

use Modules\Webhook\Events\WebhookTriggered;
use Modules\Webhook\Http\Traits\WebhookTrait;

class HandleWebhook
{
    use WebhookTrait;
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param WebhookTriggered $event
     * @return void
     */
    public function handle(WebhookTriggered $event)
    {
        \Log::info('listener is triggered', 
        ['eventName' => $event->eventName,
          'payload' => $event->payload,
        ]);


        $this->processWebhook($event->eventName, $event->payload);

    }
}

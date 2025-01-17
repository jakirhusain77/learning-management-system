<?php

namespace Modules\Webhook\Http\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Webhook\Entities\Webhook;
use Modules\Webhook\Entities\WebhookEvent;
use Modules\Webhook\Jobs\SendWebhookJob;
use Illuminate\Support\Facades\Bus;


trait WebhookTrait
{

    /**
     * @param Event $event
     * @param Payload $payload
     * 
     */
    
    public function processWebhook(string $event, mixed $payload): void
    {
        $eventId = WebhookEvent::where('event_name', $event)->value('id');

        $webhooks = Webhook::where('event_id', $eventId)
               ->where('status', Webhook::ACTIVE)
               ->get();
        if($webhooks->isEmpty()) {
            \Log::info('No webhooks found for event: ' . $event);
            return;
        }
        
        $jobs = [];
        foreach($webhooks as $webhook) {
            \Log::info('job dispatched', ['webhook' => $webhook]);
            // $jobs = new SendWebhookJob($event, $payload, $webhook);
            SendWebhookJob::dispatch($event, $payload, $webhook);
        }

            // Dispatch jobs in a batch
            // Bus::batch($jobs)->dispatch();        
    }
   
}

<?php

namespace Modules\Webhook\Http\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Webhook\Entities\Webhook;
use Modules\Webhook\Entities\WebhookEvent;
use Modules\Webhook\Jobs\SendWebhookJob;
use Illuminate\Support\Facades\Bus;
use Modules\Enrollment\Entities\Enrollment;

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

        \Log::info('Event ID: ' . $eventId);

        $webhooks = Webhook::where('event_id', $eventId)
               ->where('status', Webhook::ACTIVE)
               ->get();
        \Log::info('Webhooks found: ' . $webhooks->count());
        if($webhooks->isEmpty()) {
            \Log::info('No webhooks found for event: ' . $event);
            return;
        }
        if($payload['enrollmentId']){
        $enrollmentData = Enrollment::with('course', 'batch', 'student', 'studentAssignments', 'bootcamp', 'package')->find($payload['enrollmentId']);
        } else{
            
        }
        $payload = [
            'channel' => 'Lawsikho',
            'site' => env('APP_URL'),
            'refId' => $enrollmentData->student->id,
            'studentDetails' => [
                'name' => $enrollmentData->student->full_name,
                'primaryEmail' => null,
                'email' => $enrollmentData->student->email,
                'phone' => [
                    'code' => $enrollmentData->student?->phone_code,
                    'phoneNo' => $enrollmentData?->student?->phone_number ?? 'student does not have phone number',
                ],
            ],
            'actions' => [
                'actionType' => $payload['actionType'],
                'actionDescription' => $payload['actionDescription'] . 'with course : ' . $enrollmentData->course->course_name . 'and batch : ' . $enrollmentData->batch->batch_name
            ],
            'payload' => [
                'enrollmentId' => $enrollmentData->id,
                'timestamp' => now()->format('Y-m-d H:i:s'),
            ]
            ];

        // $payload = json_encode($payload);
        
        $jobs = [];
        \Log::info('webhooks ', ['webhooks' => $webhooks]);
        foreach($webhooks as $webhook) {
            \Log::info('job dispatched', ['webhook' => $webhook]);
            // $jobs = new SendWebhookJob($event, $payload, $webhook);
            SendWebhookJob::dispatch($event, $payload, $webhook);
        }

            // Dispatch jobs in a batch
            // Bus::batch($jobs)->dispatch();        
    }
}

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
        if(isset($payload['enrollmentId']) && $payload['enrollmentId'] != null) {
        $enrollmentData = Enrollment::with('course', 'batch', 'student',
        'studentAssignments', 'bootcamp', 'package')->find($payload['enrollmentId']);
        } else if(isset($payload['newEmail']) && $payload['newEmail'] != null){
            $oldEmail = $payload['student']['email'];
            $payload['student']['email'] = $payload['newEmail'];
        }
        $payload = [
            'channel' => 'LawSikho',
            'site' => env('APP_URL'),
            'refId' => $payload['student']['id']."-LS",
            'studentDetails' => [
                'name' => $payload['student']['full_name'],
                'primaryEmail' => $oldEmail ?? null,
                'email' => $payload['student']['email'],
                'phone' => [
                    'code' => $payload['student']['phone_code'] ?? null,
                    'phoneNo' => $payload['student']['phone']  ?? 'student does not have phone number',
                ],
            ],
            'actions' => [
                'type' => $payload['type'] ?? null,
                'actionType' => $payload['actionType'] ?? null,
                'actionDescription' => $payload['actionDescription'] ?? null,
            ],
            'payload' => [
                'enrollmentId' => $enrollmentData->id ?? null,
                'timestamp' => now()->timezone('UTC')->format('Y-m-d H:i:s'),
            ],
            'emailContentHTML' => $payload['emailContentHTML'] ?? null,
            'emailContentEML' => $payload['emailContentEML'] ?? null,
            'attachments' => $payload['attachments'] ?? [],
            'display_json' => json_encode($payload['display_json']) ?? [],
        ];

        \Log::info('payload ', ['payload' => json_encode($payload)]);
      
        \Log::info('webhooks ', ['webhooks' => $webhooks]);
        foreach($webhooks as $webhook) {
            \Log::info('job dispatched', ['webhook' => $webhook]);
         
            SendWebhookJob::dispatch($event, $payload, $webhook);
        }

    }


    protected function getActionDescription($actionType, $enrollmentData)
    {
        
        switch ($actionType) {
            case 'Course.Enrollment.AP':
                 $return =  'You are enrolled in course enrollment on assignment portal manually by '
                  . auth()->user()->full_name .' with course : ' . $enrollmentData->course->course_name . '
                   and batch : ' . $enrollmentData->batch->batch_date;
                   break;
            case 'Course.Enrollment.Lawsikho':
                 $return =  'You have purchased Course from lawsikho with course : '
                  . $enrollmentData->course->course_name . '
                    and batch : '. $enrollmentData?->batch?->batch_date;
                   break;
            case 'Bootcamp.Enrollment.Lawsikho':
                 $return =  'You have purchased Bootcamp from lawsikho with Bootcamp : '
                  . $enrollmentData->bootcamp->bootcamp_name . ' and batch : '
                   . $enrollmentData?->batch?->batch_date;
                   break;
            default:
                $return =  'no event found';
                break;
        }
        return $return;

    }
}

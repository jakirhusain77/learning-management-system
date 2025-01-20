<?php

namespace Modules\Webhook\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;
use Modules\Webhook\Entities\WebhookLog;

class SendWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;



    protected $webhook;
    protected $payload;
    protected $event;

    protected $maxAttempts = 5;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($event, $payload, $webhook)
    {
        $this->webhook = $webhook;
        $this->payload = $payload;
        $this->event = $event;
        
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        // $payload = json_encode($this->payload);
        $response = Http::withOptions((['verify' => false]))->withHeaders([
            'Content-Type' => 'application/json',
            'X-Webhook-Secret' => $this->webhook->webhook_secret,
        ])->post($this->webhook->webhook_url, $this->payload);

        \Log::info('response ', ['responsedfsdfsd' => $response]);
        

        \Log::info($response);
        $isSuccessful = $response->successful();

        \Log::info('sucess ' . $isSuccessful);

        $Log = WebhookLog::create([
            'webhook_id' => $this->webhook->id,
            'status' => $isSuccessful ? 'success' : 'failed',
            'status_code'=> $response->status(),
            'payload'=>json_encode($this->payload),
            'response'=>$response->body()
        ]);
        \Log::info('Log ', ['Log' => $Log]);


        // Handle failure
        if (!$isSuccessful) {
            $this->webhook->increment('failure_count');
            \Log::info('failure count test '. $this->webhook->failure_count);
            // Retry if failure count is less than max attempts
            if ($this->webhook->failure_count < $this->maxAttempts) {
                self::dispatch($this->event, $this->payload,$this->webhook)->delay(now()->addMinutes(10));
            } else {
                // Deactivate webhook after max attempts
                $this->webhook->update(['status' => 0]);
            }
        } else {
            // Reset failure count on success
            $this->webhook->update(['failure_count' => 0]);
        }
    }

}

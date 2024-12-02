<?php

namespace Modules\User\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendUserSubscriberTokenToScheduleApp implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $user;
    public $token;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(User $user, $token)
    {
        $this->user = $user;
        $this->token = $token;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        if($this->user->meeting_id == null || $this->user->meeting_id == ''){
            Log::error('The Requested User Does not Have A Meeting ID', [
                'user_id' => $this->user->id,
                'user_email' => $this->user->email
            ]);
            die();
        }

        try {
            
            $httpUrl = config('app.book_a_call_api_url') . '/v1/user/fcm-tokens';


            // Log the attempt
            Log::info('Attempting to send FCM token for user to Schedule App: ' . $this->user->full_name);

            try {
                $response = Http::withHeaders([
                    'Content-Type' => 'application/json'
                ])->timeout(30)->post($httpUrl, [
                    'token' => $this->token,
                    'meeting_id' => $this->user->meeting_id,
                    'channel_id' => config('app.ls_ap_fcm_channel_id')
                ]);

                // Check for successful response
                if ($response->successful()) {
                    Log::info('FCM token sent successfully to Schedule App', [
                        'user_id' => $this->user->id,
                        'response' => $response->body()
                    ]);
                } else {
                    throw new \Exception('Schedule app server returned error: ' . $response->status());
                }
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::error('Schedule app connection error', [
                    'user_id' => $this->user->id,
                    'error' => $e->getMessage()
                ]);
                // Retry logic could be implemented here
                $this->release(30); // Release back to queue and retry after 30 seconds
            }
        } catch (\Exception $e) {
            Log::error('Unexpected error while sending token to Schedule app', [
                'user_id' => $this->user->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // For unexpected errors, we might want to retry
            if ($this->attempts() < 3) {
                $this->release(60 * $this->attempts()); // Progressive delay
            } else {
                $this->fail($e);
            }
        }
    }
}

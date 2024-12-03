<?php

namespace Modules\Student\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Student\Entities\Student;

class ConfigurationException extends \Exception {}


class SendStudentSubscriberTokenToFCM implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $student;
    public $token;
    public $request;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(Student $student, $token, $request)
    {
        $this->student = $student;
        $this->token = $token;
        $this->request = $request;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            
            $httpUrl = config('app.fcm_api_url') . '/v1/subscriber';

            // Log the attempt
            Log::info('Attempting to send FCM token for student: ' . $this->student->full_name);

            try {

                $payload = [
                    'token' => $this->token,
                    'subscriber_type' => "known",
                    'name' => $this->student->full_name,
                    'ref_id' => $this->student->id,
                    'email' => $this->student->email,
                    'phone' => $this->student->phone,
                    'channel' => config('app.ls_ap_fcm_channel_id'),
                ];
                
                // Only add optional fields if they exist
                if (isset($this->request['url'])) {
                    $payload['url'] = $this->request['url'];
                }
                if (isset($this->request['browser'])) {
                    $payload['browser'] = $this->request['browser'];
                }
                if (isset($this->request['os'])) {
                    $payload['os'] = $this->request['os'];
                }


                $response = Http::withHeaders([
                    'Content-Type' => 'application/json'
                ])->timeout(30)->post($httpUrl, $payload);

                // Check for successful response
                if ($response->successful()) {
                    Log::info('FCM token sent successfully', [
                        'student_id' => $this->student->id,
                        'response' => $response->body()
                    ]);
                } else {
                    throw new \Exception('FCM server returned error: ' . $response->status());
                }
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::error('FCM connection error', [
                    'student_id' => $this->student->id,
                    'error' => $e->getMessage()
                ]);
                // Retry logic could be implemented here
                $this->release(30); // Release back to queue and retry after 30 seconds
            }
        } catch (\Exception $e) {
            Log::error('Unexpected error while sending FCM token', [
                'student_id' => $this->student->id ?? null,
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

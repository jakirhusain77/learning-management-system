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

class SendStudentSubscriberTokenToScheduleApp implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $student;
    public $token;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(Student $student, $token)
    {
        $this->student = $student;
        $this->token = $token;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            
            $httpUrl = config('app.book_a_call_api_url') . '/v1/student/fcm-tokens';

            // Log the attempt
            Log::info('Attempting to send token for student to Scheduling App: ' . $this->student->full_name);

            try {
                $response = Http::withHeaders([
                    'Content-Type' => 'application/json'
                ])->timeout(30)->post($httpUrl, [
                    'token' => $this->token,
                    'email' => $this->student->email,
                    'channel_id' => config('app.ls_ap_fcm_channel_id')
                ]);

                // Check for successful response
                if ($response->successful()) {
                    Log::info('Scheduling App token sent successfully', [
                        'student_id' => $this->student->id,
                        'response' => $response->body()
                    ]);
                } else {
                    throw new \Exception('Schedule app server returned error: ' . $response->status());
                }
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::error('Schedule app connection error', [
                    'student_id' => $this->student->id,
                    'error' => $e->getMessage()
                ]);
                // Retry logic could be implemented here
                $this->release(30); // Release back to queue and retry after 30 seconds
            }
        } catch (\Exception $e) {
            Log::error('Unexpected error while sending token To Schedule App', [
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

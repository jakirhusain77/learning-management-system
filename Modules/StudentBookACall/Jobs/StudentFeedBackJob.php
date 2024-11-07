<?php

namespace Modules\StudentBookACall\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;

class StudentFeedBackJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    protected $studentEmail;

    // Constructor to accept the email parameter
    public function __construct($studentEmail)
    {
        $this->studentEmail = $studentEmail;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $url = env('OTHER_APP_URL') . '/api/feedback-from-email/' . $this->studentEmail;

        try {
            // Sending GET request
            $response = Http::get($url);

            // Check if the response is successful
            if ($response->successful()) {
                $responseBody = $response->json();

                // Optional: Process response body if there's a success status
                if (isset($responseBody['status']) && $responseBody['status'] == 'success') {
                    \Log::info('Feedback successfully received', ['response' => $responseBody]);
                } else {
                    \Log::warning('Feedback received but status not successful', ['response' => $responseBody]);
                }
            } else {
                // Log the failure with status code and reason
                \Log::warning('Failed to receive a successful response', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                ]);
            }
        } catch (\Exception $e) {
            // Log the exception with additional context for debugging
            \Log::error('Failed to send feedback to API', [
                'url' => $url,
                'email' => $this->studentEmail,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

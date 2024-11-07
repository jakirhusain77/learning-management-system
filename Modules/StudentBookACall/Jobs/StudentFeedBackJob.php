<?php

namespace Modules\StudentBookACall\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use GuzzleHttp\Client;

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
        dd($this->studentEmail);
        $client = new Client();
        $baseApiUrl = env('OTHER_APP_URL');
        $url = $baseApiUrl . '/api/feedback-from-email/' . $this->studentEmail;
        \Log::info($url);
        try {
            // Sending GET request
            $response = $client->get($url);

            // Check if the response is successful
            if ($response->getStatusCode() == 200) {
                $responseBody = json_decode($response->getBody(), true);

                // Optional: Process response body if there's a success status
                if (isset($responseBody['status']) && $responseBody['status'] == 'success') {
                    \Log::info('Feedback successfully received', ['response' => $responseBody]);
                } else {
                    \Log::warning('Feedback received but status not successful', ['response' => $responseBody]);
                }
            }
        } catch (\Exception $e) {
            // Log the exception for debugging
            \Log::error('Failed to send feedback to API', [
                'url' => $url,
                'email' => $this->studentEmail,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

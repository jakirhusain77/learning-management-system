<?php

namespace Modules\StudentBookACall\Jobs;

use GuzzleHttp\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class CheckStudentInSA implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $data;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $client = new Client();

        // Send the data to the other application API
        try {
            $baseApiUrl = env('OTHER_APP_URL');
            $url = $baseApiUrl . '/api/check-email';

            $response = $client->post($url, [
                'json' => $this->data,  // Send the booking data as JSON
            ]);

            // Check if the status code is 200 (success)
            if ($response->getStatusCode() === 200) {
                // You can log or handle the successful response here if needed
                $responseBody = json_decode($response->getBody(), true);
                Log::info('Booking data successfully sent to other app: ' . $response->getBody());

                // Optional: Check for specific success message in the response body
                if (isset($responseBody['status']) && $responseBody['status'] == 'success') {
                    // Process success logic here if needed
                    Log::info('Booking created successfully in the other app.');
                }
            } else {
                // Handle non-200 responses as errors
                Log::error('Failed to send booking data to other app: ' . $response->getBody());
            }
        } catch (\Exception $e) {
            // Log any exceptions that occur
            Log::error('Error sending booking data to other app: ' . $e->getMessage());
        }
    }
}

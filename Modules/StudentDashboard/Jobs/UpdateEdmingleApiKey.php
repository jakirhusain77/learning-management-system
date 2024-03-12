<?php

namespace Modules\StudentDashboard\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Firebase\JWT\JWT;
use GuzzleHttp\Client;
use Modules\Student\Entities\Student;

class UpdateEdmingleApiKey implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    protected $student;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(Student $student)
    {
        $this->student = $student;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
      public function handle()
    {
            // Define the payload data
        $payload = [
            'iss' => 'LMS Law Sikho',
            'iat' => time(),
            'exp' => time() + (60 * 60),
            'first_name' => $this->student ? $this->student->full_name : '',
            'last_name' => '',
            'email' => $this->student ? $this->student->email : '',
        ];

        // Generate the token
        $token = JWT::encode($payload, env('LMS_SECRET'), 'HS256');

        // URL with JWT parameter
        $url = "https://lawsikho-api.edmingle.com/nuSource/api/v1/sso?jwt=" . $token;

        // Create Guzzle HTTP client instance
        $client = new Client();

            try {
                // Make GET request to the URL
                $response = $client->request('GET', $url);

                // Get response body
                $responseData = $response->getBody()->getContents();
                \Log::info($responseData);

                // Parse JSON response
                $data = json_decode($responseData, true);

                // Check if the API response contains an error message
                if (isset($data['error'])) {
                    \Log::error("API error: " . $data['error']['message']);
                    // Handle the error gracefully
                    // For example, you can log the error and return a failure response
                    return response()->json([
                        'success' => false,
                        'message' => 'Error updating API key: ' . $data['error']['message']
                    ]);
                }

                // Extract relevant information
                $apiKey = $data['user']['apikey'];
                $expiresAt = $data['user']['expires_at'];

                // Update database records
                $this->student->update([
                    'edmingle_api_key' => $apiKey,
                    'edmingle_expire_at' => $expiresAt,
                ]);

            \Log::info('API key and expiration date updated successfully.');

            // Return the updated user
            return $this->student;
            } catch (\Exception $e) {
                \Log::error($e->getMessage()); // Log any exceptions
                // Handle any exceptions
                return response()->json([
                    'success' => false,
                    'message' => 'Error updating API key: ' . $e->getMessage()
                ]);
            }
    }
}

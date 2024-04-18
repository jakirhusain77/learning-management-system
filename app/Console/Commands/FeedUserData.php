<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class FeedUserData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'feed:data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch user data and Feed it to the lawsikho';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Command executed at ' . now());

        // Fetch users where meeting_id is null
        $users = User::whereNull('meeting_id')->get();

        // Define API endpoint and parameters
        $apiUrl = 'https://meeting-api.lawsikho.in/v1/users';
        $apiKey = 'cal_fcc47d1f373027ea874b7abdff1d1bc1';

        // Iterate over each user
        $users->each(function ($user) use ($apiUrl, $apiKey) {
            // Prepare user data for API request
            $userData = [
                "email" => $user->email,
                "username" => $user->full_name,
                "weekStart" => "Monday",
                "brandColor" => "#555555",
                "darkBrandColor" => "#111111",
                "timeZone" => "Asia/Kolkata",
                "theme" => "dark",
                "timeFormat" => 12,
                "locale" => "en"
            ];

            // Send user data to the external API
            $response = Http::post($apiUrl . '?apiKey=' . $apiKey, $userData);

            // Handle the API response
            if ($response->successful()) {
                $responseData = $response->json();

                // Check if the response contains the 'user' key
                if (isset($responseData['user']['id'])) {
                    // Update the user's meeting_id with the 'id' from the response
                    $user->update(['meeting_id' => $responseData['user']['id']]);
                    $this->info('User data sent successfully. Meeting ID updated for user ' . $user->id);
                } else {
                    $this->error('Failed to get meeting ID: Meeting ID not found in user data for user ' . $user->id);
                }
            } else {
                $this->error('Failed to send user data for user ' . $user->id . ': ' . $response->status());
            }
        });

        $this->info('Command completed.');
    }
}

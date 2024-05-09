<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Modules\StudentBookACall\Helpers\TimezoneHelper;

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
        $users = $this->getUsersToFeed();
        $apiUrl = env('MEETING_API_BASE_URL') . 'users';
        $apiKey = env('API_KEY');
        $users->each(function ($user) use ($apiUrl, $apiKey) {
            $this->processUser($user, $apiUrl, $apiKey);
        });
        $this->info('Command completed.');
    }
    /**
     * Get users to feed.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    private function getUsersToFeed()
    {
        return User::where('status', User::USER_APPROVED)
            ->whereNull('meeting_id')
            ->get();
    }
    /**
     * Process a user.
     *
     * @param  \App\Models\User  $user
     * @param  string  $apiUrl
     * @param  string  $apiKey
     * @return void
     */
    private function processUser($user, $apiUrl, $apiKey)
    {
        $response = Http::get($apiUrl, [
            'apiKey' => $apiKey,
            'email' => $user->email
        ]);
        if (isset($response['users'][0]['id'])) {
            $this->updateUserMeetingId($user, $response->json());
        } else {
            $this->insertUser($user, $apiUrl, $apiKey);
        }
    }
    /**
     * Update user meeting ID.
     *
     * @param  \App\Models\User  $user
     * @param  array  $responseData
     * @return void
     */
    private function updateUserMeetingId($user, $responseData)
    {
        if (isset($responseData['users'][0]['id'])) {
            $user->update(['meeting_id' => $responseData['users'][0]['id']]);
            $this->info("User already exists. Meeting ID updated for user {$user->id}");
        } else {
            $this->error("Failed to get user ID from the fetched data for user {$user->id}");
        }
    }
    /**
     * Insert a new user.
     *
     * @param  \App\Models\User  $user
     * @param  string  $apiUrl
     * @param  string  $apiKey
     * @return void
     */
    private function insertUser($user, $apiUrl, $apiKey)
    {
        $timezone = TimezoneHelper::getUserTimezone($user->id);

        $response = Http::post($apiUrl . '?apiKey=' . $apiKey, [
            'email' => $user->email,
            'username' => $user->first_name . '' . $user->id,
            'weekStart' => 'Monday',
            'brandColor' => '#555555',
            'darkBrandColor' => '#111111',
            'timeZone' => 'Asia/Kolkata',
            'theme' => 'dark',
            'timeFormat' => 12,
            'timeZone' => $timezone,
            'locale' => 'es'
        ]);
        if ($response->successful()) {
            $this->updateInsertedUserMeetingId($user, $response->json());
        } else {
            $this->logError("Failed to insert user data for user {$user->id}", $response->body());
        }
    }
    /**
     * Update inserted user meeting ID.
     *
     * @param  \App\Models\User  $user
     * @param  array  $insertedUserData
     * @return void
     */
    private function updateInsertedUserMeetingId($user, $insertedUserData)
    {
        if (isset($insertedUserData['user']['id'])) {
            $user->update(['meeting_id' => $insertedUserData['user']['id']]);
            $this->info("User inserted successfully. Meeting ID updated for user {$user->id}");
        } else {
            $this->error("Failed to get user ID from the inserted data for user {$user->id}");
        }
    }
    /**
     * Log an error.
     *
     * @param  string  $message
     * @param  string  $responseBody
     * @return void
     */
    private function logError($message, $responseBody)
    {
        \Log::error($message . ': ' . $responseBody);
        $this->error($message);
    }
}

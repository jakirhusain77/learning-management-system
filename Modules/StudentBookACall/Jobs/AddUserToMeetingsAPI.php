<?php

namespace Modules\StudentBookACall\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;

class AddUserToMeetingsAPI implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    protected $user;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $apiUrl = env('MEETING_API_BASE_URL') . '/users';
        $apiKey = env('API_KEY');

        $this->processUser($this->user, $apiUrl, $apiKey);
    }


    /**
     * Process a user.
     *
     * @param  \App\Models\User  $user
     * @param  string  $apiUrl
     * @param  string  $apiKey
     * @return void
     */
    private function processUser(User $user, $apiUrl, $apiKey)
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
            \Log::info("User already exists. Meeting ID updated for user {$user->id}");
        } else {
            \Log::error("Failed to get user ID from the fetched data for user {$user->id}");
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
        $response = Http::post($apiUrl . '?apiKey=' . $apiKey, [
            'email' => $user->email,
            'username' => $user->id . $user->full_name,
            'weekStart' => 'Monday',
            'brandColor' => '#555555',
            'darkBrandColor' => '#111111',
            'timeZone' => 'Asia/Kolkata',
            'theme' => 'dark',
            'timeFormat' => 12,
            'locale' => 'es'
        ]);

        if ($response->successful()) {
            $this->updateInsertedUserMeetingId($user, $response->json());
        } else {
            \Log::error("Failed to insert user data for user {$user->id}");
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
            \Log::info("User inserted successfully. Meeting ID updated for user {$user->id}");
        } else {
            \Log::error("Failed to get user ID from the inserted data for user {$user->id}");
        }
    }
}

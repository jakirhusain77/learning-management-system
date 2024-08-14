<?php

namespace Modules\StudentBookACall\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Modules\StudentBookACall\Emails\UserRegisteredInSchedulingApp;
use Modules\StudentBookACall\Helpers\TimezoneHelper;
use Modules\User\Jobs\OtherAppMeetingIdUpdate;

class AddUserToMeetingsAPI implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $user;
    protected $apiUrl;
    protected $apiKey;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(User $user)
    {
        $this->user = $user;
        $this->apiUrl = env('MEETING_API_BASE_URL');
        $this->apiKey = env('API_KEY');
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $apiUrl = $this->apiUrl . 'users';
        $this->processUser($this->user, $apiUrl, $this->apiKey);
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
            'email' => $user->email
        ]);

        Log::info('Response data from API', ['response' => $response->body()]);

        if (isset($response['users'][0]['id'])) {
            $schedule_id = $this->getSchedule($response['users'][0]['id']);
            $this->updateUserMeetingId($user, $response->json(), $schedule_id);
        } else {
            $this->insertUser($user, $apiUrl, $apiKey);
        }
    }

    private function getUserByEamil(User $user, $apiUrl, $apiKey)
    {
        $response = Http::get($apiUrl, [
            'apiKey' => $apiKey,
            'email' => $user->email
        ]);

        if (isset($response['users'][0]['id'])) {
            $schedule_id = $this->getSchedule($response['users'][0]['id']);
            $this->updateUserMeetingId($user, $response->json(), $schedule_id);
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

            if (isset($schedule_id)) {
                $user->update([
                    'meeting_id' => $responseData['users'][0]['id']
                    // 'meeting_schedule_id' => $schedule_id
                ]);
            } else {
                // $schedule_id = $this->AddSchedule($responseData['users'][0]['id']);

                $user->update([
                    'meeting_id' => $responseData['users'][0]['id']
                    // 'meeting_schedule_id' => $schedule_id
                ]);
            }

            OtherAppMeetingIdUpdate::dispatch($user->email, $responseData['users'][0]['id'], $user->meeting_status);

            Log::info("User already exists. Meeting ID updated for user {$user->id}");
        } else {
            Log::error("Failed to get user ID from the fetched data for user {$user->id}");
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
        \Log::info("Insert User for {$user->id}");

        // Generate the timezone for the user
        $timezone = TimezoneHelper::getUserTimezone($user->id);

        // Generate a random token
        $token = Str::random(60);

        // Log the generated token
        \Log::info("Generated Token: {$token}");

        // Prepare the payload for the API request
        $payload = [
            'email' => $user->email,
            'name' => $user->full_name,
            'email_token' => $token,
            'email_token_expires_at' => Carbon::now()->addHours(8),
            'username' => $user->id . $user->first_name,
            'timeZone' => $timezone,
            'locale' => 'es'
        ];

        // Log the payload
        \Log::info("Payload: ", $payload);

        // Send the POST request to the API
        $response = Http::post("{$apiUrl}?apiKey={$apiKey}", $payload);

        // Log the response
        \Log::info("API Response: ", $response->json());

        if ($response->successful()) {
            \Log::info("User inserted successfully for {$user->id}");

            // $url = 'https://scheduling-app-development.lawsikho.dev/create-account?token=' . $token;

            // Mail::to($user->email)->send(new UserRegisteredInSchedulingApp($user, $url));

            $this->updateInsertedUserMeetingId($user, $response->json());
        } else {
            \Log::error("Failed to insert user data for user {$user->id}", [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            if ($response->successful()) {

                Log::info($response->json());
                $url = 'https://scheduling-app-development.lawsikho.dev/create-account?token=' . $token;

                Mail::to($user->email)->send(new UserRegisteredInSchedulingApp($user, $url));

                $this->updateInsertedUserMeetingId($user, $response->json());
            } else {
                Log::error("Failed to insert user data for user {$user->id}");
            }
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
        Log::info([
            'response' => $insertedUserData,
            '__file__' => __FILE__,
            '__line__' => __LINE__,
        ]);
        if (isset($insertedUserData['user']['id'])) {
            // $schedule_id = $this->AddSchedule($insertedUserData['user']['id']);

            $user->update([
                'meeting_id' => $insertedUserData['user']['id'],
                'meeting_status' => 'pending',
                'meeting_link_status' => 'primary'
                // 'meeting_schedule_id' => $schedule_id
            ]);
            Log::info([
                'response' => $user,
                '__file__' => __FILE__,
                '__line__' => __LINE__,
            ]);

            OtherAppMeetingIdUpdate::dispatch($user->email, $insertedUserData['user']['id']);

            Log::info("User inserted successfully. Meeting ID updated for user {$user->id}");
        } else {

            Log::error("Failed to get user ID from the inserted data for user {$user->id}");
        }
    }

    public function getSchedule($meeting_id)
    {
        $apiUrl = $this->apiUrl . "schedules";

        $response = Http::get($apiUrl, [
            'apiKey' => $this->apiKey,
            'userId' => $meeting_id
        ]);

        return $response["schedules"][0]["id"];
    }



    public function AddSchedule($meeting_id)
    {
        $apiUrl = $this->apiUrl . "schedules";

        $response = Http::post($apiUrl . '?apiKey=' . $this->apiKey, [
            'name' => "User Timezone",
            'timeZone' => "Asia/Kolkata",
            "userId" => $meeting_id
        ]);

        return $response["schedule"]["id"];
    }
}

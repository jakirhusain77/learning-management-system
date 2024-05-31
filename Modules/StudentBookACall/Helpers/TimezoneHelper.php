<?php

namespace Modules\StudentBookACall\Helpers;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class TimezoneHelper
{
    public static function getUserTimezone($userId)
    {
        // $apiKey = env('API_KEY');
        // $meetingApiBaseUrl = env('MEETING_API_BASE_URL');
        // if ($userId || isset(Auth::user()->id)) {
        //     $user_id = ($userId) ? $userId : Auth::user()->id;
        //     $user = User::find($user_id);
        //     if (isset($user) && $user->meeting_schedule_id) {
        //         $response = Http::get($meetingApiBaseUrl . 'schedules/' . $user->meeting_schedule_id . '?apiKey=' . $apiKey);
        //         return $response['schedule']['timeZone'];
        //     }
        // }
        return config('app.timezone');
    }
}

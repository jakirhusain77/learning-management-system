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
      return config('app.timezone');
    }
}

<?php

namespace Modules\StudentBookACall\Entities;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookACallMeetingBooking extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'meeting_user_id',
        'notes',
        'title',
        'response',
        'description',
        'event_id',
        'start_time',
        'end_time',
        'location',
        'metadata'
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'metadata' => 'json',
        'location' => 'json',
        'response' => 'json'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id'); // Make sure to specify the foreign key if it's different from the convention
    }

    // Method to retrieve today's calls
    public static function todaysCalls()
    {
        return self::whereDate('start_time', today())->get();
    }

    // Method to retrieve upcoming calls
    public static function upcomingCalls()
    {
        return self::where('start_time', '>=', Carbon::tomorrow('Asia/Kolkata')->toDateString())->get();
    }
}

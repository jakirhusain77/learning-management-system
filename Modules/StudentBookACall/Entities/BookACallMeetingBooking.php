<?php

namespace Modules\StudentBookACall\Entities;

use App\Models\User;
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
        return $this->belongsTo(User::class);
    }
}

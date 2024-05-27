<?php

namespace Modules\StudentBookACall\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\StudentBookACall\Entities\BookACallUserEvent;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BookACallUserAvailability extends Model
{
    use HasFactory;

    public const SCHEDULE_DELETED = '0';
    public const SCHEDULE_ACTIVATED = '1';


    protected $casts = [
        'availabilities' => 'json',
    ];

    protected $fillable = [
        'user_id',
        'meeting_id',
        'schedule_id',
        'schedule_title',
        'availabilities',
        'timezone',
    ];

    public function events()
    {
        return $this->hasMany(BookACallMeeting::class, 'schedule_id', 'schedule_id');
    }
}

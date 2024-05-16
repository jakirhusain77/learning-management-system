<?php

namespace Modules\StudentBookACall\Entities;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Model;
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
}

<?php

namespace Modules\StudentBookACall\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BookACallUserAvailability extends Model
{
    use HasFactory;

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

<?php

namespace Modules\StudentBookACall\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MeetingBooking extends Model
{
    use HasFactory;
    protected $fillable = [
        'email',
        'name',
        'notes',
        'guests',
        'phone',
        'start',
        'end',
        'eventTypeId',
        'timeZone',
        'language',
        'location',
        'metadata'
    ];
    protected $casts = [
        'start' => 'datetime',
        'end' => 'datetime',
        'guests' => 'json',
        'metadata' => 'json',
    ];
}

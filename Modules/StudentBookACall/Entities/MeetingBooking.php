<?php

namespace Modules\StudentBookACall\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MeetingBooking extends Model
{
    use HasFactory;

    protected $fillable = [];

    // protected static function newFactory()
    // {
    //     return \Modules\StudentBookACall\Database\factories\MeetingBookingFactory::new();
    // }
}

<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Notification\Database\factories\NotificationChannelFactory;

class NotificationChannel extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'notification_channel';
    
    protected static function newFactory()
    {
        return NotificationChannelFactory::new();
    }
}

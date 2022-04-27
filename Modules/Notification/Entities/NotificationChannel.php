<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NotificationChannel extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'notification_channel';
    
    protected static function newFactory()
    {
        return \Modules\Notification\Database\factories\NotificationChannelFactory::new();
    }
}

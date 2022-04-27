<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Notification\Database\factories\ChannelNotificationFactory;

class ChannelNotification extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'channel_notification';
    
    protected static function newFactory()
    {
        return ChannelNotificationFactory::new();
    }
}

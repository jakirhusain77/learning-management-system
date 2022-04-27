<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Notification\Database\factories\NotificationUserFactory;

class NotificationUser extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'notification_user';
    
    protected static function newFactory()
    {
        return NotificationUserFactory::new();
    }
}

<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Notification\Database\factories\NotificationTagFactory;

class NotificationTag extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'notification_tag';
    
    protected static function newFactory()
    {
        return NotificationTagFactory::new();
    }
}

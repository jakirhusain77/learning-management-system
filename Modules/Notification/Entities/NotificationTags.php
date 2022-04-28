<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Notification\Database\factories\NotificationTagsFactory;

class NotificationTags extends Model
{
    use HasFactory;

    protected $table = 'notification_tags';

    protected $guarded = [];
    
    protected static function newFactory()
    {
        return NotificationTagsFactory::new();
    }
}

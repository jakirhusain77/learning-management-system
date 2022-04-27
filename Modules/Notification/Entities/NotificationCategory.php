<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NotificationCategory extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'notification_category';
    
    protected static function newFactory()
    {
        return \Modules\Notification\Database\factories\NotificationCategoryFactory::new();
    }
}

<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Notification\Database\factories\CourseNotificationFactory;

class CourseNotification extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'course_notification';

    
    protected static function newFactory()
    {
        return CourseNotificationFactory::new();
    }
}

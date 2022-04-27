<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /**
     * @return HasMany
     */
    public function notification(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}

<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Notification\Database\factories\NotificationFactory;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'notification';
    
    protected static function newFactory()
    {
        return NotificationFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(NotificationCategory::class);
    }

    /**
     * @return BelongsTo
     */
    public function course_notification(): BelongsTo
    {
        return $this->belongsTo(CourseNotification::class);
    }
}

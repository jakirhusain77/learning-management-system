<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Course\Entities\Course;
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
     * @return BelongsTo
     */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }

    /**
     * @return BelongsTo
     */
    public function courses() : BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'id');
    }
}

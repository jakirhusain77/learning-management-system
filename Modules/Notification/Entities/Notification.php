<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Notification\Database\factories\NotificationFactory;
use Modules\Student\Entities\Student;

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
     * @return HasMany
     */
    public function course_notification(): HasMany
    {
        return $this->hasMany(CourseNotification::class);
    }

    /**
     * @return HasMany
     */
    public function batch_notification(): HasMany
    {
        return $this->hasMany(BatchNotification::class);
    }

    /**
     * @return HasMany
     */
    public function user_notification(): HasMany
    {
        return $this->hasMany(NotificationUser::class);
    }

    /**
     * @return HasMany
     */
    public function package_notification(): HasMany
    {
        return $this->hasMany(PackageNotification::class);
    }
}

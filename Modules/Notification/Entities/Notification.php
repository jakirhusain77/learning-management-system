<?php

namespace Modules\Notification\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Notification\Database\factories\NotificationFactory;
use Modules\Student\Entities\Student;
use Modules\Notification\Entities\ChannelNotification;

class Notification extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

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
        return $this->belongsTo(NotificationCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany
     */
    public function tags(): HasMany
    {
        return $this->hasMany(NotificationTag::class, 'notification_id');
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

    /**
     * @return HasMany
     */
    public function channel(): HasMany
    {
        return $this->hasMany(
            ChannelNotification::class,
            'notification_id',
            'id'
        );
    }

    /**
     * @return HasMany
     */
    public function comment(): HasMany
    {
        return $this->hasMany(NotificationComment::class, 'notification_id');
    }
}

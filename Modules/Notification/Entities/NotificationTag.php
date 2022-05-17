<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    /**
     * @return BelongsTo
     */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class, 'notification_id');
    }

    /**
     * @return BelongsTo
     */
    public function notificationTags(): BelongsTo
    {
        return $this->belongsTo(NotificationTags::class, 'tag_id');
    }
}

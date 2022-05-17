<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Notification\Database\factories\NotificationChannelFactory;

class NotificationChannel extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'notification_channel';

    public const CHANNEL_1 = 'email';
    
    protected static function newFactory()
    {
        return NotificationChannelFactory::new();
    }

    /**
     * @return HasMany
     */
    public function channel_notification() : HasMany
    {
        return $this->hasMany(ChannelNotification::class, 'channel_id', 'id');
    }
}

<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Notification\Database\factories\ChannelNotificationFactory;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationChannel;


class ChannelNotification extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $table = 'channel_notification';
    
    protected static function newFactory()
    {
        return ChannelNotificationFactory::new();
    }

     /**
     * @return BelongsTo
     */
    public function notification() : BelongsTo
    {
        return $this->belongsTo(Notification::class, 'notification_id', 'id');
    }

     /**
     * @return HasOne
     */
    public function notification_channel() : HasOne
    {
        return $this->hasOne(NotificationChannel::class, 'id', 'channel_id');
    }
}

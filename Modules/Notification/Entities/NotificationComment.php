<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Notification\Database\factories\NotificationCommentFactory;

class NotificationComment extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'notification_comments';
    
    protected static function newFactory()
    {
        return NotificationCommentFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function notification() : BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }
}

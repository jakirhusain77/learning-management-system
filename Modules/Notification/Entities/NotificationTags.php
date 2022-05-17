<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Notification\Database\factories\NotificationTagsFactory;

class NotificationTags extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'notification_tags';

    public const TAG1 = 'Class & Exercise';
    public const TAG2 = 'Success';
    public const TAG3 = 'Other Information';
    public const TAG4 = 'New Update';
    public const TAG5 = 'Task Management';

    
    protected static function newFactory()
    {
        return NotificationTagsFactory::new();
    }

    /**
     * @return HasMany
     */
    public function notification(): HasMany
    {
        return $this->hasMany(NotificationTag::class, 'tag_id');
    }
}

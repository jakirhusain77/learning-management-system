<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Notification\Database\factories\NotificationCategoryFactory;

class NotificationCategory extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'notification_category';
    
    protected static function newFactory()
    {
        return NotificationCategoryFactory::new();
    }

    /**
     * @return HasMany
     */
    public function notification(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}

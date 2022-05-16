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

    public const CATEGORY_1 = "Warning";
    public const CATEGORY_2 = "Success";
    public const CATEGORY_3 = "Information";
    public const CATEGORY_4 = "New Update";
    public const CATEGORY_5 = "Task Management";
    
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

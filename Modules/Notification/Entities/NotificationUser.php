<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Notification\Database\factories\NotificationUserFactory;
use Modules\Student\Entities\Student;

class NotificationUser extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'notification_user';
    
    protected static function newFactory()
    {
        return NotificationUserFactory::new();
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
    public function student() : BelongsTo
    {
        return $this->belongsTo(Student::class, 'user_id', 'id');
    }
}

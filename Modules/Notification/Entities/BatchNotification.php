<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Notification\Database\factories\BatchNotificationFactory;

class BatchNotification extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'batch_notification';
    
    protected static function newFactory()
    {
        return BatchNotificationFactory::new();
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
    public function batches() : BelongsTo
    {
        return $this->belongsTo(CourseBatch::class, 'batch_id', 'id');
    }
}

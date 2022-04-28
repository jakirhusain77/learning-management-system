<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
}

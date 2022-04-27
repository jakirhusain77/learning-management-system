<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BatchNotification extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'batch_notification';
    
    protected static function newFactory()
    {
        return \Modules\Notification\Database\factories\BatchNotificationFactory::new();
    }
}

<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Notifications extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return \Modules\Notification\Database\factories\NotificationsFactory::new();
    }
}

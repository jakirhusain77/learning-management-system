<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Notification\Database\factories\PackageNotificationFactory;

class PackageNotification extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'package_notification';
    
    protected static function newFactory()
    {
        return PackageNotificationFactory::new();
    }
}

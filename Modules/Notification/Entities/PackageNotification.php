<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Notification\Database\factories\PackageNotificationFactory;
use Modules\Package\Entities\Package;

class PackageNotification extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'package_notification';
    
    protected static function newFactory()
    {
        return PackageNotificationFactory::new();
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
    public function packages() : BelongsTo
    {
        return $this->belongsTo(Package::class, 'package_id', 'id');
    }
}

<?php

namespace Modules\BookDeliveryLog\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BookDeliveryLog extends Model
{
    use HasFactory;

    public const SEND_ABLE = 1;
    public const NOT_SEND_ABLE = 0;

    public const DELIVERABLE = 1;
    public const NOT_DELIVERABLE = 0;

    protected $table = "book_delivery_log";
    
    // protected static function newFactory()
    // {
    //     return \Modules\BookDeliveryLog\Database\factories\BookDeliveryLogFactory::new();
    // }
}

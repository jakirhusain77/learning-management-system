<?php

namespace Modules\BookMaster\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BookDeliveryLog extends Model
{
    use HasFactory;

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return \Modules\BookMaster\Database\factories\BookDeliveryLogFactory::new();
    }
}

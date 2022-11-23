<?php

namespace Modules\Bootcamp\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Bootcamp\Database\factories\BootcampFactory;

class Bootcamp extends Model
{
    use HasFactory;
    
    protected static function newFactory()
    {
        return BootcampFactory::new();
    }
}

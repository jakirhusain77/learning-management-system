<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PerformanceCoachBlockSlot extends Model
{
    use HasFactory;

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return \Modules\PerformanceCoach\Database\factories\PerformanceCoachBlockSlotFactory::new();
    }
}

<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PerformanceCoachRange extends Model
{
    use HasFactory;

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return \Modules\PerformanceCoach\Database\factories\PerformanceCoachRangeFactory::new();
    }
}

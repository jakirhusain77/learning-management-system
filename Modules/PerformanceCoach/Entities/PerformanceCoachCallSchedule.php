<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachCallScheduleFactory;

class PerformanceCoachCallSchedule extends Model
{
    use HasFactory;
    
    protected static function newFactory(): PerformanceCoachCallScheduleFactory
    {
        return PerformanceCoachCallScheduleFactory::new();
    }
}

<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachCallOutcomeFactory;

class PerformanceCoachCallOutcome extends Model
{
    use HasFactory;

    protected static function newFactory(): PerformanceCoachCallOutcomeFactory
    {
        return PerformanceCoachCallOutcomeFactory::new();
    }
}

<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachSlotFactory;

class PerformanceCoachSlot extends Model
{
    use HasFactory;

    public const OPEN = 'O';
    public const BOOKED = 'B';
    public const NOT_AVAILABLE = 'N';
    protected $fillable = [];

    protected static function newFactory()
    {
        return PerformanceCoachSlotFactory::new();
    }
}

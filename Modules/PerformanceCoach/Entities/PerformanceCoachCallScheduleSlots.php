<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachCallScheduleSlotsFactory;

class PerformanceCoachCallScheduleSlots extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function newFactory(): PerformanceCoachCallScheduleSlotsFactory
    {
        return PerformanceCoachCallScheduleSlotsFactory::new();
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(PerformanceCoachCallSchedule::class, 'call_id');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(PerformanceCoachSlot::class, 'slot_id');
    }
}

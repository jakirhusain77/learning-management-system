<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /**
     * @return HasMany
     */
    public function pc_call_schedules(): HasMany
    {
        return $this->hasMany(PerformanceCoachCallSchedule::class, 'slot_id', 'id');
    }

    /**
     * @return HasMany
     */
    public function pc_block_slots(): HasMany
    {
        return $this->hasMany(PerformanceCoachBlockSlot::class, 'slot_id', 'id');
    }
}

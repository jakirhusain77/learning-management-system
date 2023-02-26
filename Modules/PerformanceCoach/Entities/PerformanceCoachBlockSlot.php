<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformanceCoachBlockSlot extends Model
{
    use HasFactory;

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return \Modules\PerformanceCoach\Database\factories\PerformanceCoachBlockSlotFactory::new();
    }

    /**
     * @return belongsTo
     */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(PerformanceCoachSlot::class, 'slot_id', 'id');
    }
}

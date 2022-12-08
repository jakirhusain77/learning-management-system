<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachCallOutcomeFactory;

class PerformanceCoachCallOutcome extends Model
{
    use HasFactory;

    protected static function newFactory(): PerformanceCoachCallOutcomeFactory
    {
        return PerformanceCoachCallOutcomeFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(
            PerformanceCoachCallSchedule::class,
            'pc_call_schedule_id'
        );
    }
}

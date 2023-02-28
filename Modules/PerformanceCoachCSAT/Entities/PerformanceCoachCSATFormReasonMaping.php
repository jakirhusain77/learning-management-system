<?php

namespace Modules\PerformanceCoachCSAT\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\PerformanceCoachCSAT\Database\factories\PerformanceCoachCSATFormReasonMappingFactory;

class PerformanceCoachCSATFormReasonMaping extends Model
{
    use HasFactory;

    protected $table = 'performance_coach_csat_form_reason_mapping';

    protected $guarded = [];

    protected static function newFactory(): PerformanceCoachCSATFormReasonMappingFactory
    {
        return PerformanceCoachCSATFormReasonMappingFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function performanceCoachCSATForm(): BelongsTo
    {
        return $this->belongsTo(PerformanceCoachCSATForm::class, 'csat_id');
    }

    /**
     * @return BelongsTo
     */
    public function performanceCoachCSATFormReason(): BelongsTo
    {
        return $this->belongsTo(
            PerformanceCoachCSATFormReason::class,
            'reason_id'
        );
    }
}

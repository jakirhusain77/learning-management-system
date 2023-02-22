<?php

namespace Modules\PerformanceCoachCSAT\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\PerformanceCoachCSAT\Database\factories\PerformanceCoachCSATFormReasonFactory;

class PerformanceCoachCSATFormReason extends Model
{
    use HasFactory;

    protected $table = 'performance_coach_csat_form_reason';

    protected $guarded = [];

    public const COMMON = 'Y';
    public const NOT_COMMON = 'N';

    protected static function newFactory(): PerformanceCoachCSATFormReasonFactory
    {
        return PerformanceCoachCSATFormReasonFactory::new();
    }

    /**
     * @return HasMany
     */
    public function performanceCSATFormReasonsMapping(): HasMany
    {
        return $this->hasMany(
            PerformanceCoachCSATFormReasonMaping::class,
            'reason_id'
        );
    }

    /**
     * @return HasMany
     */
    public function children(): HasMany
    {
        return $this->hasMany(__CLASS__, 'parent_id', 'id');
    }
}

<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachSuspendedCategoryFactory;

class PerformanceCoachSuspendedCategory extends Model
{
    use HasFactory;

    protected $table = 'performance_coach_call_suspended_categories';

    protected $fillable = [];

    /**
     * @return PerformanceCoachSuspendedCategoryFactory
     */
    protected static function newFactory(): PerformanceCoachSuspendedCategoryFactory
    {
        return PerformanceCoachSuspendedCategoryFactory::new();
    }

    /**
     * @return HasMany
     */
    public function callSchedules(): HasMany
    {
        return $this->hasMany(
            PerformanceCoachCallSchedule::class,
            'suspended_category_id'
        );
    }
}

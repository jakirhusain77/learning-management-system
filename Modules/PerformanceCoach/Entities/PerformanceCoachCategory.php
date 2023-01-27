<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachCategoryFactory;

class PerformanceCoachCategory extends Model
{
    use HasFactory;

    protected $table = 'performance_coach_call_categories';

    protected static function newFactory(): PerformanceCoachCategoryFactory
    {
        return PerformanceCoachCategoryFactory::new();
    }

    public function callSchedules(): HasMany
    {
        return $this->hasMany(PerformanceCoachCallSchedule::class, 'category_id');
    }
}

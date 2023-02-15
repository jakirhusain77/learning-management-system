<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PerformanceCoachSuspendedCategory extends Model
{
    use HasFactory;
 
    protected $table = 'performance_coach_call_suspended_categories';

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return \Modules\PerformanceCoach\Database\factories\PerformanceCoachSuspendedCategoryFactory::new();
    }

    public function callSchedules(): HasMany
    {
        return $this->hasMany(PerformanceCoachCallSchedule::class, 'suspended_category_id');
    }
}

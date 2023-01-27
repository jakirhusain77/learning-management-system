<?php

namespace Modules\PerformanceCoach\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachCallScheduleFactory;
use Modules\Student\Entities\Student;

class PerformanceCoachCallSchedule extends Model
{
    use HasFactory;

    public const ACTIVE = 1;
    public const DEACTIVE = 0;

    public const TYPE_WEEKLY = 1;
    public const TYPE_MONTHLY = 2;

    protected static function newFactory(): PerformanceCoachCallScheduleFactory
    {
        return PerformanceCoachCallScheduleFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo
     */
    public function performanceCoach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performance_coach_id');
    }

    /**
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PerformanceCoachCategory::class, 'category_id');
    }

    /**
     * @return HasOne
     */
    public function callOutcome(): HasOne
    {
        return $this->hasOne(
            PerformanceCoachCallOutcome::class,
            'pc_call_schedule_id'
        );
    }
}

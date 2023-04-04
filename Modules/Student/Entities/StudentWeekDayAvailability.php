<?php

namespace Modules\Student\Entities;

use App\Models\WeekDay;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\PerformanceCoach\Entities\PerformanceCoachRange;
use Modules\Student\Database\factories\StudentWeekDayAvailabilityFactory;

class StudentWeekDayAvailability extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function newFactory(): StudentWeekDayAvailabilityFactory
    {
        return StudentWeekDayAvailabilityFactory::new();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function weekDay(): BelongsTo
    {
        return $this->belongsTo(WeekDay::class, 'weekday_id');
    }

    public function range(): BelongsTo
    {
        return $this->belongsTo(PerformanceCoachRange::class, 'range_id');
    }
}

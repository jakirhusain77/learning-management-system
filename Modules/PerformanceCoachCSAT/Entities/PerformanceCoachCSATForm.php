<?php

namespace Modules\PerformanceCoachCSAT\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoachCSAT\Database\factories\PerformanceCoachCSATFormFactory;
use Modules\Student\Entities\Student;

class PerformanceCoachCSATForm extends Model
{
    use HasFactory;

    public const STATUS_TYPE_1 = 'A';
    public const STATUS_TYPE_2 = 'P';
    public const STATUS_TYPE_3 = 'D';

    protected $table = 'performance_coach_csat_form';

    protected $guarded = [];

    protected static function newFactory(): PerformanceCoachCSATFormFactory
    {
        return PerformanceCoachCSATFormFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo
     */
    public function call(): BelongsTo
    {
        return $this->belongsTo(PerformanceCoachCallSchedule::class, 'call_id');
    }

    /**
     * @return BelongsTo
     */
    public function performanceCoach(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany
     */
    public function performanceCoachCSATFormReasonMapping(): HasMany
    {
        return $this->hasMany(
            PerformanceCoachCSATFormReasonMaping::class,
            'csat_id'
        );
    }
}

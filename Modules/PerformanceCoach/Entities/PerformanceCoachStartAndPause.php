<?php

namespace Modules\PerformanceCoach\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachStartAndPauseFactory;
use Modules\Student\Entities\Student;

class PerformanceCoachStartAndPause extends Model
{
    use HasFactory;

    public const REQUEST_FOR_PAUSE = 1;
    public const REQUEST_PAUSE_CANCELED_BY_STUDENT = 2;
    public const REQUEST_PAUSE_APPROVED_BY_ADMIN = 3;
    public const REQUEST_FOR_RESUME = 4;
    public const REQUEST_RESUME_APPROVED_BY_ADMIN = 5;
    public const REQUEST_RESUME_CANCELED_BY_STUDENT = 6;

    protected $guarded = [];

    protected static function newFactory(): PerformanceCoachStartAndPauseFactory
    {
        return PerformanceCoachStartAndPauseFactory::new();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function pauseApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pause_approved_by');
    }

    public function resumeApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resume_approved_by');
    }
}

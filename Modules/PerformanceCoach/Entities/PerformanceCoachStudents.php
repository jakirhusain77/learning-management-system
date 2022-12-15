<?php

namespace Modules\PerformanceCoach\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachStudentsFactory;
use Modules\Student\Entities\Student;

class PerformanceCoachStudents extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = "performance_coach_students";

    public const ACTIVE=1;
    public const PENDING=2;
    public const DEACTIVE=3;

    protected static function newFactory(): PerformanceCoachStudentsFactory
    {
        return PerformanceCoachStudentsFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performance_coach_id');
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}

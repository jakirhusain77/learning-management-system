<?php

namespace Modules\Result\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\Result\Database\factories\ResultFactory;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Result extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    public const ACTIVE = 1;
    public const PENDING = 2;
    public const DEACTIVE = 0;
    public const RESUBMIT = 3;
    public const EVALUATED = 5;
    public const EMAIL_SENT = 1;
    public const EMAIL_NOT_SENT = 0;

    public const REVIEW_DONE = 1;
    public const REVIEW_NOT_DONE = 0;

    public const REASON_ONE = 'Resubmission due to high plagiarism';
    public const REASON_TWO = 'Resubmission due to incorrect submission by student';
    public const REASON_THREE = 'Resubmission due to incomplete assignment';
    public const REASON_FOUR = 'Resubmission due to low marks resubmission after evaluator feedback';

    protected $guarded = [];

    protected static function newFactory()
    {
        return ResultFactory::new();
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => 'integer',
        'evaluation_due_date' => 'datetime',
        'evaluation_date' => 'datetime',
        'email_verified_at' => 'datetime'
    ];

    /**
     * @return BelongsTo
     */
    public function student_assignment(): BelongsTo
    {
        return $this->belongsTo(StudentAssignment::class, 'assignment_id');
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
    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany
     */
    public function resultExerciseScores(): HasMany
    {
        return $this->hasMany(ResultExerciseScore::class, 'result_id');
    }

    /**
     * @return HasMany
     */
    public function courseFeaturedAssignmentMapping(): HasMany
    {
        return $this->hasMany(
            CourseFeaturedAssignmentMapping::class,
            'result_id'
        );
    }

    /**
     * @return HasMany
     */
    public function evaluatorcsatform(): HasMany
    {
        return $this->hasMany(EvaluatorCSATForm::class);
    }

    /**
     * @return HasMany
     */
    public function studentResultVideoMapping(): HasMany
    {
        return $this->hasMany(StudentResultVideoMapping::class, 'result_id');
    }
}

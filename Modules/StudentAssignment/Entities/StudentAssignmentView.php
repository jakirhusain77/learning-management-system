<?php

namespace Modules\StudentAssignment\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\StudentResultVideoMapping;
use Modules\Topic\Entities\Topic;

class StudentAssignmentView extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'student_assignments_view';
    
    protected static function newFactory()
    {
        // return \Modules\StudentAssignment\Database\factories\StudentAssignmentViewFactory::new();
    }

    public const STATUS_DEACTIVE = 0;
    public const STATUS_ACTIVE = 1;
    public const STATUS_PENDING = 2;
    public const STATUS_SUBMITTED = 3;
    public const STATUS_RESUBMITTED = 4;
    public const STATUS_EVALUATED = 5;

    public const RESUBMIT_COUNTER = 4;
    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return BelongsTo
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }


    /**
     * @return BelongsTo
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * @return Model|null
     */
    public function active_result(): ?Model
    {
        return $this->results()
            ->where('status', Result::ACTIVE)
            ->first();
    }

    /**
     * @return HasMany
     */
    public function results(): HasMany
    {
        return $this->hasMany(Result::class, 'assignment_id');
    }

    /**
     * @return HasMany
     */
    public function courseFeaturedAssignmentMapping(): HasMany
    {
        return $this->hasMany(
            CourseFeaturedAssignmentMapping::class,
            'assignment_id'
        );
    }

    /**
     * @return HasMany
     */
    public function studentResultVideoMapping(): HasMany
    {
        return $this->hasMany(
            StudentResultVideoMapping::class,
            'assignment_id'
        );
    }

    /**
     * @return HasOne
     */
    public function assignmentCsatForm(): HasOne
    {
        return $this->hasOne(AssignmentCSATForm::class, 'assignment_id', 'id');
    }


    /**
     * @return BelongsTo
     */

    public function topics(): BelongsTo
    {
    return $this->belongsTo(Topic::class, 'topic_id');
    }

    /**
     * @return BelongsTo
     */
    public function courses(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * @return BelongsTo
     */

    public function batches(): BelongsTo
    {
        return $this->belongsTo(CourseBatch::class, 'batch_id');
    }



}

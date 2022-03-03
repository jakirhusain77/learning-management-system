<?php

namespace Modules\Assignment\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Assignment\Database\factories\AssignmentFactory;
use Modules\Course\Entities\Course;
use Modules\Package\Entities\Package;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\Topic;

class Assignment extends Model
{
    use HasFactory;

    public const TYPE_SUBJECTIVE = 0;
    public const TYPE_WRITTEN = 1;
    public const PLAGIARISM_NO = 0;
    public const PLAGIARISM_YES = 1;
    public const STATUS_ACTIVE = 1;
    public const STATUS_DISABLED = 0;
    protected $guarded = [];

    protected static function newFactory()
    {
        return AssignmentFactory::new();
    }

    /**
     * @return HasMany
     */
    public function studentAssignments(): HasMany
    {
        return $this->hasMany(StudentAssignment::class, 'assignment_id');
    }

    /**
     * @return BelongsTo
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return BelongsTo
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /**
     * @return BelongsTo
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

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
}

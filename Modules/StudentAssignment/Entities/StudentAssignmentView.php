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

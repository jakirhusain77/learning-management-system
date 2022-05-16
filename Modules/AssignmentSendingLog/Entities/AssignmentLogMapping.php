<?php

namespace Modules\AssignmentSendingLog\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentSendingLog\Database\factories\AssignmentLogMappingFactory;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;

class AssignmentLogMapping extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'assignment_log_mapping';
    
    protected static function newFactory()
    {
        return AssignmentLogMappingFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function assignmentLog(): BelongsTo
    {
        return $this->belongsTo(AssignmentLog::class, 'assignment_log_id');
    }

    /**
     * @return BelongsTo
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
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
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }
}

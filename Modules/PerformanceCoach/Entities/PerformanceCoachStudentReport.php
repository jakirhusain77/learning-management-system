<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Student\Entities\Student;

class PerformanceCoachStudentReport extends Model
{
    const MAIL_SENT = 1;
    const MAIL_NOT_SENT = 0;

    protected $guarded = [];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}

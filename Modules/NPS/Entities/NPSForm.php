<?php

namespace Modules\NPS\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\NPS\Database\factories\NPSFormFactory;
use Modules\Student\Entities\Student;

class NPSForm extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'nps_form';

    public const SURVEY_TYPE_1 = 'one_month';
    public const SURVEY_TYPE_2 = 'completed';
    
    protected static function newFactory()
    {
        return NPSFormFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function student() : BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo
     */
    public function enrollment() : BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    /**
     * @return BelongsTo
     */
    public function course() : BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * @return BelongsTo
     */
    public function batch() : BelongsTo
    {
        return $this->belongsTo(CourseBatch::class, 'batch_id');
    }
}

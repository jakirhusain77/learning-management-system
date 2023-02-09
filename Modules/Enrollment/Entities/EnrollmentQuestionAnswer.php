<?php

namespace Modules\Enrollment\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Enrollment\Database\factories\EnrollmentQuestionAnswerFactory;
use Modules\Student\Entities\Student;

class EnrollmentQuestionAnswer extends Model
{
    use HasFactory;

    public const TYPE_STUDENT = 'student';
    protected $guarded = [];

    protected $casts = [
        'answer' => 'array'
    ];

    /**
     * @return EnrollmentQuestionAnswerFactory
     */
    protected static function newFactory(): EnrollmentQuestionAnswerFactory
    {
        return EnrollmentQuestionAnswerFactory::new();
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
    public function question(): BelongsTo
    {
        return $this->belongsTo(EnrollmentQuestion::class, 'question_id');
    }
}

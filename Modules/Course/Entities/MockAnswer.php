<?php

namespace Modules\Course\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;

class MockAnswer extends Model
{
    use HasFactory;

    
    protected $table = 'course_optional_question_answers';

    
    protected $fillable = [
        'enrollment_id',
        'student_id',
        'question',
        'answer',
    ];

    
    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }

    
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}

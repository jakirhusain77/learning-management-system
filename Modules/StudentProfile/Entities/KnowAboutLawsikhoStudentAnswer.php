<?php

namespace Modules\StudentProfile\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KnowAboutLawsikhoStudentAnswer extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'know_about_lawsikho_student_answer';
    
    protected static function newFactory()
    {
        return \Modules\StudentProfile\Database\factories\KnowAboutLawsikhoStudentAnswerFactory::new();
    }
}

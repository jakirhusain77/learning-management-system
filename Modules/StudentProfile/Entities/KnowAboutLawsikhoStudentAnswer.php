<?php

namespace Modules\StudentProfile\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\StudentProfile\Database\factories\KnowAboutLawsikhoStudentAnswerFactory;

class KnowAboutLawsikhoStudentAnswer extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'know_about_lawsikho_student_answer';

    /**
     * @return KnowAboutLawsikhoStudentAnswerFactory
     */
    protected static function newFactory(): KnowAboutLawsikhoStudentAnswerFactory
    {
        return KnowAboutLawsikhoStudentAnswerFactory::new();
    }

    public function question(): HasOne
    {
        return $this->hasOne(KnowAboutLawsikhoQuestion::class, 'answer_id');
    }
}

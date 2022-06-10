<?php

namespace Modules\StudentProfile\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\StudentProfile\Database\factories\KnowAboutLawsikhoQuestionFactory;

class KnowAboutLawsikhoQuestion extends Model
{
    use HasFactory;

    protected $table = 'know_about_lawsikho_question';

    protected static function newFactory()
    {
        return KnowAboutLawsikhoQuestionFactory::new();
    }
}

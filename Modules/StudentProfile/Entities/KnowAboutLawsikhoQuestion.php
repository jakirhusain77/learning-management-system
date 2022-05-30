<?php

namespace Modules\StudentProfile\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class KnowAboutLawsikhoQuestion extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'know_about_lawsikho_question';
    
    protected static function newFactory()
    {
        return \Modules\StudentProfile\Database\factories\KnowAboutLawsikhoQuestionFactory::new();
    }
}

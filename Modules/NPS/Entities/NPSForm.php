<?php

namespace Modules\NPS\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NPSForm extends Model
{
    use HasFactory;

    public const SURVEY_TYPE_1 = 'one_month';
    public const SURVEY_TYPE_2 = 'completed';
    
    protected static function newFactory()
    {
        return \Modules\NPS\Database\factories\NPSFormFactory::new();
    }
}

<?php

namespace Modules\NPS\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\NPS\Database\factories\NPSFormFactory;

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
}

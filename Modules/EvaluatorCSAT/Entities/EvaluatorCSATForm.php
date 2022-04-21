<?php

namespace Modules\EvaluatorCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EvaluatorCSATForm extends Model
{
    use HasFactory;

    public const STATUS_TYPE_1 = 'A';
    public const STATUS_TYPE_2 = 'P';
    public const STATUS_TYPE_3 = 'D';

    protected $table = 'evaluator_csat_form';

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return \Modules\EvaluatorCSAT\Database\factories\EvaluatorCSATFormFactory::new();
    }
}

<?php

namespace Modules\EvaluatorCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EvaluatorCSATFormReason extends Model
{
    use HasFactory;

    protected $table = 'evaluator_csat_form_reason';

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return \Modules\EvaluatorCSAT\Database\factories\EvaluatorCSATFormReasonFactory::new();
    }
}

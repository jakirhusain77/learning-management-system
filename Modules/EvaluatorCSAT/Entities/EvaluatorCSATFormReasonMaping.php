<?php

namespace Modules\EvaluatorCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EvaluatorCSATFormReasonMaping extends Model
{
    use HasFactory;

    protected $table = 'evaluator_csat_form_reason_maping';

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return \Modules\EvaluatorCSAT\Database\factories\EvaluatorCSATFormReasonMapingFactory::new();
    }
}

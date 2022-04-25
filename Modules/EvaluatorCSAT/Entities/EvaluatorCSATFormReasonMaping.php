<?php

namespace Modules\EvaluatorCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluatorCSATFormReasonMaping extends Model
{
    use HasFactory;

    protected $table = 'evaluator_csat_form_reason_maping';

    protected $guarded = [];
    
    protected static function newFactory()
    {
        return \Modules\EvaluatorCSAT\Database\factories\EvaluatorCSATFormReasonMapingFactory::new();
    }

      /**
     * @return BelongsTo
     */
    public function evaluatorCSATForm(): BelongsTo
    {
        return $this->belongsTo(EvaluatorCSATForm::class,'csat_id');
    }

    /**
     * @return BelongsTo
     */
    public function evaluatorCSATFormReason(): BelongsTo
    {
        return $this->belongsTo(EvaluatorCSATFormReason::class,'reason_id');
    }
}

<?php

namespace Modules\EvaluatorCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluatorCSATFormReason extends Model
{
    use HasFactory;

    protected $table = 'evaluator_csat_form_reason';

    protected $guarded = [];

    protected static function newFactory()
    {
        return \Modules\EvaluatorCSAT\Database\factories\EvaluatorCSATFormReasonFactory::new();
    }

    /**
     * @return HasMany
     */
    public function evaluatorCSATFormReasonsMapping(): HasMany
    {
        return $this->hasMany(EvaluatorCSATFormReasonMaping::class, 'reason_id');
    }

    /**
     * @return HasMany
     */
    public function children(): HasMany
    {
        return $this->hasMany(__CLASS__, 'parent_id', 'id');
    }
}

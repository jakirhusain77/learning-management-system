<?php

namespace Modules\ClassCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\ClassCSAT\Database\factories\ClassCSATFormReasonMapingFactory;

class ClassCSATFormReasonMaping extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = "class_csat_form_reason_maping";
    
    protected static function newFactory()
    {
        return ClassCSATFormReasonMapingFactory::new();
    }

     /**
     * @return BelongsTo
     */
    public function classCSATForm(): BelongsTo
    {
        return $this->belongsTo(ClassCSATForm::class,'csat_id');
    }

    /**
     * @return BelongsTo
     */
    public function classCSATFormReason(): BelongsTo
    {
        return $this->belongsTo(ClassCSATFormReason::class,'reason_id');
    }
}

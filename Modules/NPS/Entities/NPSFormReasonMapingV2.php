<?php

namespace Modules\NPS\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\NPS\Database\factories\NPSFormReasonMapingFactory;

class NPSFormReasonMapingV2 extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'nps_form_reason_mapping_v2';
    protected $guarded = [];
    
    protected static function newFactory()
    {
        return NPSFormReasonMapingFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function NPSFormV2(): BelongsTo
    {
        return $this->belongsTo(NPSFormV2::class,'nps_id');
    }

    /**
     * @return BelongsTo
     */
    public function NPSFormReason(): BelongsTo
    {
        return $this->belongsTo(NPSFormReason::class,'reason_id');
    }

}

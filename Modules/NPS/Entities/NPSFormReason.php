<?php

namespace Modules\NPS\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\NPS\Database\factories\NPSFormReasonFactory;

class NPSFormReason extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *  
     * @var string
     */

    protected $fillable = [];
    protected $table = 'nps_form_reason';

    protected static function newFactory()
    {
        return NPSFormReasonFactory::new();
    }

    /**
     * @return HasMany
     */
    public function NPSFormReasonsMapping(): HasMany
    {
        return $this->hasMany(NPSFormReasonMaping::class,'reason_id');
    }

}

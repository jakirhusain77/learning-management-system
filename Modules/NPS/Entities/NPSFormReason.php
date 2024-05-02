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

    public const LikeQuestionId = 18;
    public const DisLikeQuestionId = 27;

    protected static function newFactory()
    {
        return NPSFormReasonFactory::new();
    }

    /**
     * @return HasMany
     */
    public function NPSFormReasonMaping(): HasMany
    {
        return $this->hasMany(NPSFormReasonMaping::class, 'reason_id');
    }

    public function NPSFormSubQuestions()
    {
        return $this->hasMany(NPSFormReason::class, 'parent_id', 'id');
    }
}

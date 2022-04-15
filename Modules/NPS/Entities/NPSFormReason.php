<?php

namespace Modules\NPS\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\NPS\Database\factories\NPSFormReasonFactory;

class NPSFormReason extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'nps_form_reason';

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return NPSFormReasonFactory::new();
    }
}

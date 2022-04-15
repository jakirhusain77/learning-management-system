<?php

namespace Modules\NPS\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\NPS\Database\factories\NPSFormReasonMapingFactory;

class NPSFormReasonMaping extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'nps_form_reason_maping';

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return NPSFormReasonMapingFactory::new();
    }
}

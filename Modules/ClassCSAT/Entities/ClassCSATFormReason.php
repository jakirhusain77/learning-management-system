<?php

namespace Modules\ClassCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\ClassCSAT\Database\factories\ClassCSATFormReasonFactory;

class ClassCSATFormReason extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = "class_csat_form_reason";
    
    protected static function newFactory()
    {
        return ClassCSATFormReasonFactory::new();
    }

    /**
     * @return HasMany
     */
    public function classCSATFormReasonsMaping(): HasMany
    {
        return $this->hasMany(ClassCSATFormReasonMaping::class,'reason_id');
    }
}
